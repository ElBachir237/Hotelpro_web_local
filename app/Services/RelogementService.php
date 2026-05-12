<?php

namespace App\Services;

use App\Models\Relogement;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class RelogementService
{
    public function __construct(
        protected ClientNotificationService $clientNotificationService
    ) {}

    /**
     * Retourne l'enregistrement en séjour actuel pour une chambre.
     */
    public static function getCurrentStayForRoom(int $roomId): ?Reservation
    {
        return Reservation::where('room_id', $roomId)
            ->where('status', 'checked_in')
            ->whereDate('check_in_date', '<=', now()->toDateString())
            ->whereDate('check_out_date', '>=', now()->toDateString())
            ->with(['room', 'roomType'])
            ->first();
    }

    /**
     * Chambres disponibles pour un délogement (tous types, libres).
     */
    public function getAvailableRoomsForRelogement(Reservation $reservation): \Illuminate\Support\Collection
    {
        $hotelId = $reservation->hotel_id;
        $checkOut = $reservation->check_out_date;
        $excludeRoomId = $reservation->room_id;

        return Room::where('hotel_id', $hotelId)
            ->where('id', '!=', $excludeRoomId)
            ->where('status', 'available')
            ->get()
            ->filter(function (Room $room) use ($checkOut) {
                return $room->isAvailableForPeriod(now(), $checkOut);
            });
    }

    /**
     * Exécuter le délogement avec gestion stricte des statuts.
     */
    public function execute(
        Reservation $reservation,
        int $newRoomId,
        string $reason,
        User $movedBy,
        ?string $observation = null,
        ?int $panneId = null
    ): Relogement {
        if (empty($reason) || empty($observation)) {
            throw new \InvalidArgumentException('Le motif et l\'observation sont obligatoires.');
        }

        $oldRoom = Room::findOrFail($reservation->room_id);
        $newRoom = Room::findOrFail($newRoomId);

        return DB::transaction(function () use ($reservation, $oldRoom, $newRoom, $reason, $observation, $movedBy, $panneId) {
            
            $finalReason = $reason . ' : ' . $observation;
            
            // 1. Déterminer les futurs états de l'ancienne chambre
            $techState = 'normal';
            $cleanState = 'clean';
            $occupState = 'free';
            
            if ($reason === 'Panne Technique') {
                $techState = 'maintenance'; // Sera retourné par getGlobalStatus()
            } else {
                // Changement de standing : vérifier la durée
                $startDate = $reservation->checked_in_at ?? $reservation->check_in_date;
                $stayDurationInDays = Carbon::parse($startDate)->diffInDays(now());
                
                if ($stayDurationInDays >= 1) {
                    $cleanState = 'dirty';
                    $occupState = 'released'; // État spécial pour déclencher 'ready' ou 'cleaning'
                }
            }

            // 2. Création de l'historique
            $relogement = Relogement::create([
                'reservation_id' => $reservation->id,
                'old_room_id' => $oldRoom->id,
                'new_room_id' => $newRoom->id,
                'panne_id' => $panneId,
                'reason' => $finalReason,
                'moved_at' => now(),
                'moved_by' => $movedBy->id,
            ]);

            // 3. Mise à jour Réservation
            $reservation->update([
                'room_id' => $newRoom->id,
                'room_type_id' => $newRoom->room_type_id
            ]);

            // 4. Mise à jour Ancienne Chambre
            $oldRoom->update([
                'technical_state' => $techState,
                'cleaning_state' => $cleanState,
                'occupation_state' => $occupState,
            ]);
            
            // Synchroniser le statut global selon la logique du modèle Room
            $oldRoom->syncStatusFromStates();

            // Si c'est sale, on lance l'opération de nettoyage
            if ($cleanState === 'dirty') {
                if (class_exists('\App\Services\HousekeepingService')) {
                    try {
                        app('\App\Services\HousekeepingService')->createCleaningTask($oldRoom, 'Relogement client (Séjour > 24h)');
                    } catch (\Exception $e) {
                        \Log::error('Erreur création tâche nettoyage délogement: ' . $e->getMessage());
                    }
                }
            }

            // 5. Mise à jour Nouvelle Chambre
            $newRoom->update([
                'occupation_state' => 'occupied',
            ]);
            $newRoom->syncStatusFromStates();

            // 6. Notification Client
            try {
                $this->clientNotificationService->sendRelogementNotification($reservation->fresh(), $relogement);
            } catch (\Exception $e) {}

            return $relogement;
        });
    }
}
