<?php

namespace App\Jobs;

use App\Models\Room;
use App\Modules\Housekeeping\Models\HousekeepingTask;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CreateDailyCleaningTasks implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * Créer les tâches de nettoyage quotidien pour les chambres occupées.
     *
     * - Ne modifie pas les états de chambre (occupation_state / cleaning_state / technical_state).
     * - Crée une tâche HousekeepingTask::TYPE_IN_STAY en statut pending pour aujourd'hui
     *   lorsqu'aucune tâche de ce type n'existe déjà pour la chambre à la date du jour.
     */
    public function handle(): void
    {
        $today = now()->toDateString();

        Room::where('occupation_state', 'occupied')
            ->with('hotel')
            ->chunkById(100, function ($rooms) use ($today) {
                /** @var \App\Models\Room $room */
                foreach ($rooms as $room) {
                    $hasTaskToday = HousekeepingTask::where('room_id', $room->id)
                        ->where('hotel_id', $room->hotel_id)
                        ->where('type', HousekeepingTask::TYPE_IN_STAY)
                        ->whereDate('created_at', $today)
                        ->exists();

                    if ($hasTaskToday) {
                        continue;
                    }

                    HousekeepingTask::create([
                        'hotel_id' => $room->hotel_id,
                        'room_id' => $room->id,
                        'type' => HousekeepingTask::TYPE_IN_STAY,
                        'planned_date' => $today,
                        'status' => HousekeepingTask::STATUS_PENDING,
                    ]);
                }
            });
    }
}

