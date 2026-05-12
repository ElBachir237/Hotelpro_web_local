<?php

namespace App\Services;

use App\Models\CleaningSession;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomAssignment;
use App\Models\RoomStateHistory;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Axe 5 spec : assignation des chambres (à nettoyer) aux agents housekeeping.
 */
class CleaningAssignmentService
{
    /**
     * Session du jour pour l'hôtel (ouverte ou créée).
     *
     * Stratégie robuste (SQLite + concurrence légère) :
     * 1) on cherche d'abord une session existante
     * 2) si rien n'existe, on tente un create() dans un try/catch
     * 3) si la contrainte UNIQUE se déclenche, on relit simplement la session existante.
     */
    public function getOrCreateTodaySession(int $hotelId, ?int $createdBy = null): CleaningSession
    {
        $today = now()->toDateString();

        // 1) Chercher d'abord avec whereDate pour ignorer l'heure/format
        $session = CleaningSession::where('hotel_id', $hotelId)
            ->whereDate('session_date', $today)
            ->first();

        if ($session) {
            return $session;
        }

        // 2) Tenter de créer
        try {
            return CleaningSession::create([
                'hotel_id'     => $hotelId,
                'session_date' => $today,
                'created_by'   => $createdBy,
                'status'       => CleaningSession::STATUS_OPEN,
            ]);
        } catch (\Exception $e) {
            // 3) En cas d'erreur (probablement contrainte UNIQUE), on cherche une dernière fois
            $fallback = CleaningSession::where('hotel_id', $hotelId)
                ->whereDate('session_date', $today)
                ->first();

            if ($fallback) {
                return $fallback;
            }

            // Si on ne trouve toujours rien, on relance l'erreur pour ne pas retourner null
            throw $e;
        }
    }

    /**
     * Assigner une chambre (EN_ATTENTE_NETTOYAGE) à un agent. Passe la chambre en ASSIGNEE.
     */
    public function assignRoomToAgent(Room $room, User $agent, User $assignedBy): RoomAssignment
    {
        if ($room->cleaning_state !== 'pending') {
            throw new \InvalidArgumentException("La chambre {$room->room_number} n'est pas en attente de nettoyage (état actuel : {$room->cleaning_state}).");
        }
        if ($agent->hotel_id !== $room->hotel_id || !$agent->hasRole('housekeeping')) {
            throw new \InvalidArgumentException('Agent invalide pour cet hôtel.');
        }

        $session = $this->getOrCreateTodaySession($room->hotel_id, $assignedBy->id);
        $existing = RoomAssignment::where('cleaning_session_id', $session->id)->where('room_id', $room->id)->first();
        if ($existing) {
            throw new \InvalidArgumentException("Cette chambre est déjà assignée.");
        }

        return DB::transaction(function () use ($room, $agent, $assignedBy, $session) {
            $assignment = RoomAssignment::create([
                'cleaning_session_id' => $session->id,
                'room_id' => $room->id,
                'agent_id' => $agent->id,
                'assigned_by' => $assignedBy->id,
                'assigned_at' => now(),
                'status' => RoomAssignment::STATUS_ASSIGNED,
                'auto_assigned' => false,
            ]);
            $room->update(['cleaning_state' => 'assigned']);
            $room->syncStatusFromStates();
            RoomStateHistory::create([
                'room_id' => $room->id,
                'state_type' => 'cleaning',
                'previous_value' => 'pending',
                'new_value' => 'assigned',
                'changed_by' => $assignedBy->id,
                'service' => 'housekeeping',
                'notes' => 'Chambre assignée à ' . $agent->name,
                'changed_at' => now(),
            ]);
            return $assignment;
        });
    }

    /**
     * Charge par agent pour la session du jour : nb assignées, nb terminées.
     */
    public function getAgentsWithCharge(int $hotelId, ?string $sessionDate = null): \Illuminate\Support\Collection
    {
        $sessionDate = $sessionDate ?? now()->toDateString();
        $session = CleaningSession::forHotel($hotelId)->forDate($sessionDate)->first();
        $agents = User::where('hotel_id', $hotelId)->role('housekeeping')->orderBy('name')->get();
        $assignments = $session
            ? RoomAssignment::where('cleaning_session_id', $session->id)->get()
            : collect();

        return $agents->map(function (User $agent) use ($assignments) {
            $mine = $assignments->where('agent_id', $agent->id);
            return (object) [
                'user' => $agent,
                'assigned_count' => $mine->count(),
                'done_count' => $mine->where('status', RoomAssignment::STATUS_DONE)->count(),
                'in_progress_count' => $mine->where('status', RoomAssignment::STATUS_IN_PROGRESS)->count(),
            ];
        });
    }

    /**
     * Fallback : l'agent prend en charge une chambre EN_ATTENTE_NETTOYAGE non assignée (auto_assigned = true).
     */
    public function takeOverRoom(Room $room, User $agent): RoomAssignment
    {
        if ($room->cleaning_state !== 'pending') {
            throw new \InvalidArgumentException("La chambre {$room->room_number} n'est pas en attente de nettoyage.");
        }
        if ($agent->hotel_id !== $room->hotel_id || !$agent->hasRole('housekeeping')) {
            throw new \InvalidArgumentException('Accès refusé.');
        }

        $session = $this->getOrCreateTodaySession($room->hotel_id, null);
        $existing = RoomAssignment::where('cleaning_session_id', $session->id)->where('room_id', $room->id)->first();
        if ($existing) {
            throw new \InvalidArgumentException("Cette chambre est déjà assignée.");
        }

        return DB::transaction(function () use ($room, $agent, $session) {
            $assignment = RoomAssignment::create([
                'cleaning_session_id' => $session->id,
                'room_id' => $room->id,
                'agent_id' => $agent->id,
                'assigned_by' => null,
                'assigned_at' => now(),
                'status' => RoomAssignment::STATUS_ASSIGNED,
                'auto_assigned' => true,
            ]);
            $room->update(['cleaning_state' => 'assigned']);
            $room->syncStatusFromStates();
            RoomStateHistory::create([
                'room_id' => $room->id,
                'state_type' => 'cleaning',
                'previous_value' => 'pending',
                'new_value' => 'assigned',
                'changed_by' => $agent->id,
                'service' => 'housekeeping',
                'notes' => 'Prise en charge par l\'agent (auto-assignée)',
                'changed_at' => now(),
            ]);
            return $assignment;
        });
    }

    /**
     * Dernier client parti (pour affichage dans le modal d'assignation).
     */
    public function getLastGuestForRoom(Room $room): ?object
    {
        $reservation = Reservation::where('room_id', $room->id)
            ->where('status', 'checked_out')
            ->whereNotNull('checked_out_at')
            ->orderByDesc('checked_out_at')
            ->first();
        if (!$reservation) {
            return null;
        }
        return (object) [
            'name' => $reservation->data['nom'] ?? $reservation->client_full_name ?? 'N/A',
            'checked_out_at' => $reservation->checked_out_at,
        ];
    }

    /**
     * Réassignation possible uniquement si chambre en ASSIGNEE (pas encore commencée).
     */
    public function canReassign(Room $room): bool
    {
        if ($room->cleaning_state !== 'assigned') {
            return false;
        }
        $session = CleaningSession::forHotel($room->hotel_id)->forDate(now()->toDateString())->first();
        if (!$session) {
            return true;
        }
        $assignment = RoomAssignment::where('cleaning_session_id', $session->id)->where('room_id', $room->id)->first();
        return $assignment && $assignment->status === RoomAssignment::STATUS_ASSIGNED;
    }

    /**
     * Désassigner une chambre (revenir en pending) — seulement si status = assigned.
     */
    public function unassignRoom(Room $room, User $by): void
    {
        if ($room->cleaning_state !== 'assigned') {
            throw new \InvalidArgumentException("Seules les chambres assignées (non commencées) peuvent être désassignées.");
        }
        $session = CleaningSession::forHotel($room->hotel_id)->forDate(now()->toDateString())->first();
        if (!$session) {
            return;
        }
        $assignment = RoomAssignment::where('cleaning_session_id', $session->id)->where('room_id', $room->id)->first();
        if (!$assignment || $assignment->status !== RoomAssignment::STATUS_ASSIGNED) {
            throw new \InvalidArgumentException("Aucune assignation à annuler.");
        }
        DB::transaction(function () use ($room, $assignment, $by) {
            $assignment->delete();
            $room->update(['cleaning_state' => 'pending']);
            $room->syncStatusFromStates();
            RoomStateHistory::create([
                'room_id' => $room->id,
                'state_type' => 'cleaning',
                'previous_value' => 'assigned',
                'new_value' => 'pending',
                'changed_by' => $by->id,
                'service' => 'housekeeping',
                'notes' => 'Assignation annulée',
                'changed_at' => now(),
            ]);
        });
    }
}
