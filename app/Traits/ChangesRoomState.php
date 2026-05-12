<?php

namespace App\Traits;

use App\Models\Room;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

trait ChangesRoomState
{
    /**
     * Changer de manière sécurisée les états d'une chambre.
     *
     * - Wrappe le changement dans une transaction.
     * - Verrouille la ligne de chambre avec lockForUpdate().
     * - Journalise les états avant/après dans room_state_logs.
     * - Recalcule toujours le statut global via syncStatusFromStates().
     *
     * @param  Room   $room       Chambre à mettre à jour (sera rechargée/verrouillée en BDD).
     * @param  array  $newStates  Clés principales : occupation_state, cleaning_state, technical_state.
     *                            Des attributs supplémentaires peuvent être fournis (ex: out_of_service_reason),
     *                            ils seront persistés dans la même transaction.
     * @param  string $reason     Contexte métier (optionnel).
     */
    protected function changeRoomState(Room $room, array $newStates, string $reason = ''): Room
    {
        return DB::transaction(function () use ($room, $newStates, $reason) {
            /** @var Room $lockedRoom */
            $lockedRoom = Room::whereKey($room->getKey())->lockForUpdate()->firstOrFail();

            $user = Auth::user();
            $role = null;
            if ($user && method_exists($user, 'roles')) {
                $role = $user->roles->pluck('name')->first();
            }

            $beforeOccupation = $lockedRoom->occupation_state ?? null;
            $beforeCleaning = $lockedRoom->cleaning_state ?? null;
            $beforeTechnical = $lockedRoom->technical_state ?? null;

            // Appliquer les 3 états principaux (ne jamais modifier 'status' directement ici).
            $stateKeys = ['occupation_state', 'cleaning_state', 'technical_state'];
            foreach ($stateKeys as $key) {
                if (array_key_exists($key, $newStates)) {
                    $lockedRoom->{$key} = $newStates[$key];
                }
            }

            // Appliquer, le cas échéant, des attributs supplémentaires à persister avec les états.
            foreach ($newStates as $key => $value) {
                if (in_array($key, $stateKeys, true)) {
                    continue;
                }
                // On laisse le modèle/l'ORM lever une exception si la propriété est invalide.
                $lockedRoom->{$key} = $value;
            }

            // Recalcule et persiste le statut global (sauvegarde aussi les nouveaux états et attributs).
            $lockedRoom->syncStatusFromStates();

            // Journaliser la transition complète (avant/après).
            DB::table('room_state_logs')->insert([
                'room_id' => $lockedRoom->id,
                'user_id' => $user?->id,
                'role' => $role,
                'occupation_state_before' => $beforeOccupation,
                'occupation_state_after' => $lockedRoom->occupation_state,
                'cleaning_state_before' => $beforeCleaning,
                'cleaning_state_after' => $lockedRoom->cleaning_state,
                'technical_state_before' => $beforeTechnical,
                'technical_state_after' => $lockedRoom->technical_state,
                'reason' => $reason,
                'created_at' => now(),
            ]);

            return $lockedRoom->fresh();
        });
    }
}

