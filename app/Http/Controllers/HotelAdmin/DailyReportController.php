<?php

namespace App\Http\Controllers\HotelAdmin;

use App\Http\Controllers\Controller;
use App\Models\CleaningSession;
use App\Models\DailyReport;
use App\Models\Room;
use App\Models\RoomAssignment;
use App\Models\RoomChecklist;
use App\Models\Panne;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Axe 3 : rapport journalier housekeeping.
 * Résumé du jour (live) + historique des rapports générés.
 */
class DailyReportController extends Controller
{
    /**
     * Résumé du jour (données live) + liste des rapports passés.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel) {
            return redirect()->route('hotel.dashboard')->with('error', 'Aucun hôtel.');
        }

        $today = now()->format('Y-m-d');
        $session = CleaningSession::forHotel($hotel->id)->forDate($today)->first();

        $todayLive = [
            'rooms_pending' => Room::where('hotel_id', $hotel->id)->where('occupation_state', 'released')->where('cleaning_state', 'pending')->count(),
            'rooms_assigned' => 0,
            'rooms_in_progress' => 0,
            'rooms_done' => 0,
            'rooms_auto_assigned' => 0,
            'checklists_completed' => 0,
            'checklists_forced' => 0,
            'pannes_en_attente' => Panne::where('hotel_id', $hotel->id)->whereIn('status', [Panne::STATUS_SIGNALEE, Panne::STATUS_EN_COURS])->count(),
        ];

        if ($session) {
            $assignments = RoomAssignment::where('cleaning_session_id', $session->id)->get();
            $todayLive['rooms_assigned'] = $assignments->where('status', RoomAssignment::STATUS_ASSIGNED)->count();
            $todayLive['rooms_in_progress'] = $assignments->where('status', RoomAssignment::STATUS_IN_PROGRESS)->count();
            $todayLive['rooms_done'] = $assignments->where('status', RoomAssignment::STATUS_DONE)->count();
            $todayLive['rooms_auto_assigned'] = $assignments->where('auto_assigned', true)->count();
            $checklists = RoomChecklist::where('cleaning_session_id', $session->id)->whereNotNull('completed_at')->get();
            $todayLive['checklists_completed'] = $checklists->count();
            $todayLive['checklists_forced'] = $checklists->whereNotNull('forced_by')->count();
        }

        $reports = DailyReport::where('hotel_id', $hotel->id)
            ->orderByDesc('report_date')
            ->limit(31)
            ->get();

        return view('hotel.daily-reports.index', compact('hotel', 'todayLive', 'reports'));
    }

    /**
     * Afficher un rapport généré (date passée).
     */
    public function show(DailyReport $dailyReport)
    {
        $user = Auth::user();
        if ($user->hotel_id !== $dailyReport->hotel_id) {
            abort(404);
        }

        $dailyReport->load('hotel');
        return view('hotel.daily-reports.show', compact('dailyReport'));
    }
}
