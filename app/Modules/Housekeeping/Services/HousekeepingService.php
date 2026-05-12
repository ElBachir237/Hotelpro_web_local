<?php

namespace App\Modules\Housekeeping\Services;

use App\Core\RulesEngine\RoomStateValidator;
use App\Models\ChecklistItemResult;
use App\Models\ChecklistTemplate;
use App\Models\CleaningSession;
use App\Models\Room;
use App\Models\RoomChecklist;
use App\Models\RoomStateHistory;
use App\Models\User;
use App\Services\CleaningAssignmentService;
use App\Modules\Housekeeping\Events\CleaningCompleted;
use App\Modules\Housekeeping\Events\CleaningStarted;
use App\Modules\Housekeeping\Models\HousekeepingTask;
use App\Modules\Laundry\Models\ClientLinen;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use App\Traits\ChangesRoomState;

class HousekeepingService
{
    use ChangesRoomState;
    public function __construct(
        protected RoomStateValidator $stateValidator,
        protected NotificationService $notificationService
    ) {}

    /**
     * Démarrer le nettoyage d'une chambre (pending → in_progress).
     */
    public function startCleaning(Room $room, User $user): void
    {
        $this->ensureRoomBelongsToUserHotel($room, $user);

        $previous = $room->cleaning_state ?? 'none';
        if (!in_array($previous, ['pending', 'assigned'], true)) {
            throw new \InvalidArgumentException("La chambre {$room->room_number} n'est pas en attente de nettoyage ou assignée.");
        }

        DB::transaction(function () use ($room, $user, $previous) {
            // Changement d'état sécurisé (transaction + lockForUpdate + syncStatusFromStates + room_state_logs)
            $updatedRoom = $this->changeRoomState(
                $room,
                ['cleaning_state' => 'in_progress'],
                'Nettoyage démarré par le service des étages'
            );

            RoomStateHistory::create([
                'room_id' => $updatedRoom->id,
                'state_type' => 'cleaning',
                'previous_value' => $previous,
                'new_value' => 'in_progress',
                'changed_by' => $user->id,
                'service' => 'housekeeping',
                'notes' => 'Nettoyage démarré',
                'changed_at' => now(),
            ]);

            HousekeepingTask::where('room_id', $updatedRoom->id)
                ->whereIn('status', [HousekeepingTask::STATUS_PENDING, HousekeepingTask::STATUS_IN_PROGRESS])
                ->update([
                    'status' => HousekeepingTask::STATUS_IN_PROGRESS,
                    'assigned_to' => $user->id,
                    'started_at' => now(),
                ]);

            // Axe 5 : mettre à jour room_assignment si présent
            $session = CleaningSession::forHotel($updatedRoom->hotel_id)->forDate(now()->toDateString())->first();
            if ($session) {
                \App\Models\RoomAssignment::where('cleaning_session_id', $session->id)
                    ->where('room_id', $updatedRoom->id)
                    ->where('status', \App\Models\RoomAssignment::STATUS_ASSIGNED)
                    ->update(['started_at' => now(), 'status' => \App\Models\RoomAssignment::STATUS_IN_PROGRESS]);

                // Axe 1 : créer la checklist de nettoyage (points par type de chambre)
                $templates = ChecklistTemplate::where('hotel_id', $updatedRoom->hotel_id)
                    ->where('room_type_id', $updatedRoom->room_type_id)
                    ->where('active', true)
                    ->orderBy('display_order')
                    ->get();
                if ($templates->isNotEmpty()) {
                    $roomChecklist = RoomChecklist::create([
                        'room_id' => $updatedRoom->id,
                        'cleaning_session_id' => $session->id,
                        'agent_id' => $user->id,
                        'started_at' => now(),
                    ]);
                    foreach ($templates as $tpl) {
                        ChecklistItemResult::create([
                            'room_checklist_id' => $roomChecklist->id,
                            'checklist_template_id' => $tpl->id,
                            'checked' => false,
                        ]);
                    }
                }
            }
        });

        event(new CleaningStarted($room->fresh(), $user));
    }

    /**
     * Terminer le nettoyage d'une chambre (in_progress → done). La chambre passe en "Prête".
     * Il faut ensuite soit marquer Disponible (markRoomAvailable) soit signaler une panne (reportMaintenance).
     * Si $clientLinenDescription est renseigné, crée un enregistrement "Linge client – Chambre" et notifie la buanderie.
     * Si $forceComplete est true (déblocage admin), la checklist n'est pas vérifiée et forced_by/force_note sont enregistrés.
     */
    public function completeCleaning(Room $room, User $user, ?string $notes = null, ?string $clientLinenDescription = null, bool $forceComplete = false, ?string $forceNote = null, ?int $forcedBy = null): void
    {
        $this->ensureRoomBelongsToUserHotel($room, $user);

        $previousCleaning = $room->cleaning_state ?? 'none';
        if (!in_array($previousCleaning, ['in_progress', 'pending', 'assigned'], true)) {
            throw new \InvalidArgumentException("La chambre {$room->room_number} n'a pas de nettoyage en cours.");
        }
        if ($previousCleaning !== 'in_progress') {
            throw new \InvalidArgumentException("La chambre {$room->room_number} doit être en cours de nettoyage pour être validée.");
        }

        // Axe 1 : vérifier que la checklist est complète (sauf déblocage admin)
        if (!$forceComplete) {
            $session = CleaningSession::forHotel($room->hotel_id)->forDate(now()->toDateString())->first();
            if ($session) {
                $roomChecklist = RoomChecklist::where('room_id', $room->id)
                    ->where('cleaning_session_id', $session->id)
                    ->whereNull('completed_at')
                    ->first();
                if ($roomChecklist && !$roomChecklist->isComplete()) {
                    throw new \InvalidArgumentException("Veuillez compléter tous les points obligatoires de la checklist avant de valider le nettoyage.");
                }
            }
        }

        $task = HousekeepingTask::where('room_id', $room->id)
            ->whereIn('status', [HousekeepingTask::STATUS_PENDING, HousekeepingTask::STATUS_IN_PROGRESS])
            ->first();

        DB::transaction(function () use ($room, $user, $previousCleaning, $notes, $clientLinenDescription, $task, $forceComplete, $forceNote, $forcedBy) {
            // Chambre "Prête" : cleaning_state = done, occupation_state reste released (status = ready)
            $updatedRoom = $this->changeRoomState(
                $room,
                ['cleaning_state' => 'done'],
                $notes ?? 'Nettoyage terminé – chambre prête'
            );

            RoomStateHistory::create([
                'room_id' => $updatedRoom->id,
                'state_type' => 'cleaning',
                'previous_value' => $previousCleaning,
                'new_value' => 'done',
                'changed_by' => $user->id,
                'service' => 'housekeeping',
                'notes' => $notes ?? 'Nettoyage terminé – chambre prête',
                'changed_at' => now(),
            ]);

            HousekeepingTask::where('room_id', $updatedRoom->id)
                ->whereIn('status', [HousekeepingTask::STATUS_PENDING, HousekeepingTask::STATUS_IN_PROGRESS])
                ->update([
                    'status' => HousekeepingTask::STATUS_DONE,
                    'completed_at' => now(),
                    'notes' => $notes,
                ]);

            // Axe 5 : marquer room_assignment comme done
            $session = CleaningSession::forHotel($updatedRoom->hotel_id)->forDate(now()->toDateString())->first();
            if ($session) {
                \App\Models\RoomAssignment::where('cleaning_session_id', $session->id)
                    ->where('room_id', $updatedRoom->id)
                    ->whereIn('status', [\App\Models\RoomAssignment::STATUS_ASSIGNED, \App\Models\RoomAssignment::STATUS_IN_PROGRESS])
                    ->update(['completed_at' => now(), 'status' => \App\Models\RoomAssignment::STATUS_DONE]);

                // Axe 1 : marquer la checklist comme complétée (avec déblocage admin si forçage)
                $updateData = ['completed_at' => now()];
                if ($forceComplete && $forcedBy !== null && trim((string) $forceNote) !== '') {
                    $updateData['forced_by'] = $forcedBy;
                    $updateData['force_note'] = trim($forceNote);
                }
                RoomChecklist::where('room_id', $updatedRoom->id)
                    ->where('cleaning_session_id', $session->id)
                    ->whereNull('completed_at')
                    ->update($updateData);
            }

            // Pas de passage occupation_state à free ici : la réception/housekeeping choisit "Disponible" ou "En attente de maintenance"

            if (!empty(trim((string) $clientLinenDescription))) {
                    $clientLinen = ClientLinen::create([
                        'hotel_id' => $updatedRoom->hotel_id,
                    'source' => ClientLinen::SOURCE_ROOM,
                        'room_id' => $updatedRoom->id,
                    'reservation_id' => null,
                    'housekeeping_task_id' => $task?->id,
                    'received_at' => now(),
                    'received_by' => $user->id,
                    'status' => ClientLinen::STATUS_PENDING_PICKUP,
                    'description' => trim($clientLinenDescription),
                    'notes' => $notes,
                    'client_name' => null,
                ]);
                $this->notificationService->notifyLaundry(
                    $room->hotel_id,
                    'client_linen_room',
                    'Linge client – Chambre',
                    "Linge client signalé en chambre {$room->room_number} par le service des étages.",
                    'info',
                    null,
                    $clientLinen,
                    route('laundry.client-linen.index', ['source' => 'room']),
                    'Voir le linge client – Chambre'
                );
            }
        });

        event(new CleaningCompleted($room->fresh(), $user, $notes));
    }

    /**
     * Marquer une chambre "Prête" comme Disponible (avec notes optionnelles). Irréversible.
     */
    public function markRoomAvailable(Room $room, User $user, ?string $notes = null): void
    {
        $this->ensureRoomBelongsToUserHotel($room, $user);

        $status = $room->getGlobalStatus();
        if ($status !== 'ready') {
            throw new \InvalidArgumentException("Seules les chambres en état « Prête » peuvent être marquées Disponible. État actuel : {$status}.");
        }

        $previousOccupation = $room->occupation_state ?? 'released';
        $previousCleaning = $room->cleaning_state ?? 'done';

        DB::transaction(function () use ($room, $user, $previousOccupation, $previousCleaning, $notes) {
            $updatedRoom = $this->changeRoomState(
                $room,
                [
                    'occupation_state' => 'free',
                    'cleaning_state' => 'none',
                ],
                $notes ?? 'Chambre marquée disponible par le service des étages'
            );

            RoomStateHistory::create([
                'room_id' => $updatedRoom->id,
                'state_type' => 'occupation',
                'previous_value' => $previousOccupation,
                'new_value' => 'free',
                'changed_by' => $user->id,
                'service' => 'housekeeping',
                'notes' => $notes ?? 'Chambre marquée disponible',
                'changed_at' => now(),
            ]);
            RoomStateHistory::create([
                'room_id' => $updatedRoom->id,
                'state_type' => 'cleaning',
                'previous_value' => $previousCleaning,
                'new_value' => 'none',
                'changed_by' => $user->id,
                'service' => 'housekeeping',
                'notes' => $notes ?? 'Chambre disponible',
                'changed_at' => now(),
            ]);
        });

        event(new CleaningCompleted($room->fresh(), $user, $notes));
    }

    /**
     * Démarrer un passage (nettoyage en séjour) dans une chambre occupée. La chambre reste occupée.
     */
    public function startInStayCleaning(Room $room, User $user): void
    {
        $this->ensureRoomBelongsToUserHotel($room, $user);

        $today = now()->toDateString();
        $existing = HousekeepingTask::where('room_id', $room->id)
            ->where('type', HousekeepingTask::TYPE_IN_STAY)
            ->where('planned_date', $today)
            ->whereIn('status', [HousekeepingTask::STATUS_PENDING, HousekeepingTask::STATUS_IN_PROGRESS])
            ->first();

        if ($existing) {
            if ($existing->status === HousekeepingTask::STATUS_PENDING) {
                $existing->update([
                    'status' => HousekeepingTask::STATUS_IN_PROGRESS,
                    'assigned_to' => $user->id,
                    'started_at' => now(),
                ]);
            }
            return;
        }

        HousekeepingTask::create([
            'hotel_id' => $room->hotel_id,
            'room_id' => $room->id,
            'type' => HousekeepingTask::TYPE_IN_STAY,
            'planned_date' => $today,
            'status' => HousekeepingTask::STATUS_IN_PROGRESS,
            'assigned_to' => $user->id,
            'started_at' => now(),
        ]);
    }

    /**
     * Terminer un passage (nettoyage en séjour). La chambre reste occupée.
     */
    public function completeInStayCleaning(Room $room, User $user, ?string $notes = null): void
    {
        $this->ensureRoomBelongsToUserHotel($room, $user);

        $today = now()->toDateString();
        $task = HousekeepingTask::where('room_id', $room->id)
            ->where('type', HousekeepingTask::TYPE_IN_STAY)
            ->where('planned_date', $today)
            ->whereIn('status', [HousekeepingTask::STATUS_PENDING, HousekeepingTask::STATUS_IN_PROGRESS])
            ->first();

        if (!$task) {
            throw new \InvalidArgumentException("Aucun passage en séjour en cours pour la chambre {$room->room_number}.");
        }

        $task->update([
            'status' => HousekeepingTask::STATUS_DONE,
            'completed_at' => now(),
            'notes' => $notes,
        ]);
    }

    protected function ensureRoomBelongsToUserHotel(Room $room, User $user): void
    {
        if ($user->hotel_id !== $room->hotel_id) {
            throw new \InvalidArgumentException('Cette chambre n\'appartient pas à votre hôtel.');
        }
    }
}
