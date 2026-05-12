<?php

namespace App\Console\Commands;

use App\Models\CleaningSession;
use App\Models\DailyReport;
use App\Models\Hotel;
use App\Models\Panne;
use App\Models\RoomAssignment;
use App\Models\RoomChecklist;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Axe 3 : rapport journalier housekeeping.
 * Agrège pour chaque hôtel : room_assignments, checklists, indicateurs (nettoyées, en attente, auto-assignées, temps moyen).
 */
class GenerateDailyHousekeepingReport extends Command
{
    protected $signature = 'housekeeping:generate-daily-report {date? : Date (Y-m-d), défaut = hier}';

    protected $description = 'Génère le rapport journalier housekeeping pour tous les hôtels (agrégation assignations, checklists, indicateurs).';

    public function handle(): int
    {
        $dateStr = $this->argument('date') ?? now()->subDay()->format('Y-m-d');
        $date = \Carbon\Carbon::parse($dateStr)->startOfDay();

        $hotels = Hotel::all();
        if ($hotels->isEmpty()) {
            $this->warn('Aucun hôtel.');
            return self::SUCCESS;
        }

        foreach ($hotels as $hotel) {
            $this->generateForHotel($hotel->id, $date);
        }

        $this->info("Rapport(s) généré(s) pour le {$date->format('d/m/Y')}.");
        return self::SUCCESS;
    }

    private function generateForHotel(int $hotelId, \Carbon\Carbon $date): void
    {
        $session = CleaningSession::forHotel($hotelId)->forDate($date->format('Y-m-d'))->first();

        $assignments = $session
            ? RoomAssignment::where('cleaning_session_id', $session->id)->get()
            : collect();

        $done = $assignments->where('status', RoomAssignment::STATUS_DONE);
        $inProgress = $assignments->where('status', RoomAssignment::STATUS_IN_PROGRESS);
        $assigned = $assignments->where('status', RoomAssignment::STATUS_ASSIGNED);
        $autoAssignedCount = $assignments->where('auto_assigned', true)->count();

        $durations = $done->filter(fn ($a) => $a->started_at && $a->completed_at)->map(function ($a) {
            return $a->started_at->diffInMinutes($a->completed_at);
        });
        $avgDurationMinutes = $durations->isEmpty() ? null : (int) round($durations->avg());

        $roomChecklists = $session
            ? RoomChecklist::where('cleaning_session_id', $session->id)->whereNotNull('completed_at')->get()
            : collect();
        $checklistsForced = $roomChecklists->where('forced_by', '!=', null)->count();

        $pannesReportDate = Panne::where('hotel_id', $hotelId)
            ->whereDate('reported_at', $date->format('Y-m-d'))
            ->count();
        $pannesEnAttente = Panne::where('hotel_id', $hotelId)
            ->whereIn('status', [Panne::STATUS_SIGNALEE, Panne::STATUS_EN_COURS])
            ->count();

        $data = [
            'rooms_assigned' => $assigned->count(),
            'rooms_in_progress' => $inProgress->count(),
            'rooms_done' => $done->count(),
            'rooms_auto_assigned' => $autoAssignedCount,
            'checklists_completed' => $roomChecklists->count(),
            'checklists_forced' => $checklistsForced,
            'avg_duration_minutes' => $avgDurationMinutes,
            'pannes_signalees_today' => $pannesReportDate,
            'pannes_en_attente' => $pannesEnAttente,
        ];

        $report = DailyReport::where('hotel_id', $hotelId)->whereDate('report_date', $date)->first();
        if ($report) {
            $report->update(['data' => $data, 'generated_at' => now()]);
        } else {
            try {
                DailyReport::create([
                    'hotel_id' => $hotelId,
                    'report_date' => $date->format('Y-m-d'),
                    'data' => $data,
                    'generated_at' => now(),
                ]);
            } catch (UniqueConstraintViolationException $e) {
                DailyReport::where('hotel_id', $hotelId)->whereDate('report_date', $date)->first()?->update(['data' => $data, 'generated_at' => now()]);
            }
        }
    }
}
