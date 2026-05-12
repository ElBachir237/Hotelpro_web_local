<?php

namespace App\Jobs;

use App\Models\Reservation;
use App\Traits\ChangesRoomState;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ExpirePendingReservations implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;
    use ChangesRoomState;

    /**
     * Exécuter le job.
     *
     * Annule les blocages de chambres créés par des réservations en attente
     * qui ont dépassé leur délai de grâce (pending_until).
     */
    public function handle(): void
    {
        $now = now();

        Reservation::where('status', 'pending')
            ->whereNotNull('pending_until')
            ->where('pending_until', '<', $now)
            ->chunkById(50, function ($reservations) {
                /** @var \App\Models\Reservation $reservation */
                foreach ($reservations as $reservation) {
                    $room = $reservation->room;

                    if (!$room) {
                        continue;
                    }

                    // Remettre la chambre dans un état totalement libre côté moteurs internes.
                    $this->changeRoomState($room, [
                        'occupation_state' => 'free',
                        'cleaning_state' => 'none',
                        'technical_state' => 'normal',
                    ], 'Expiration automatique de la réservation en attente (pending_until dépassé)');
                }
            });
    }
}

