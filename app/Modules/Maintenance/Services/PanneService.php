<?php

namespace App\Modules\Maintenance\Services;

use App\Models\Panne;
use App\Models\PanneIntervention;
use App\Models\Room;
use App\Modules\Maintenance\Models\MaintenanceArea;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Traits\ChangesRoomState;

class PanneService
{
    use ChangesRoomState;
    /**
     * Signaler une panne (chambre ou espace).
     */
    public function report(
        int $hotelId,
        int $panneTypeId,
        int $panneCategoryId,
        string $locationType,
        ?int $roomId,
        ?int $maintenanceAreaId,
        string $description,
        User $reporter,
        string $criticality = Panne::CRITICALITY_IMPORTANT,
        array $photos = []
    ): Panne {
        $this->ensureHotelAccess($hotelId, $reporter);
        $this->ensureLocation($locationType, $roomId, $maintenanceAreaId, $hotelId);
        if (!array_key_exists($criticality, Panne::CRITICALITIES)) {
            $criticality = Panne::CRITICALITY_IMPORTANT;
        }

        return DB::transaction(function () use (
            $hotelId, $panneTypeId, $panneCategoryId, $locationType, $roomId, $maintenanceAreaId,
            $description, $reporter, $criticality, $photos
        ) {
            $panne = Panne::create([
                'hotel_id' => $hotelId,
                'panne_type_id' => $panneTypeId,
                'panne_category_id' => $panneCategoryId,
                'location_type' => $locationType,
                'room_id' => $roomId,
                'maintenance_area_id' => $maintenanceAreaId,
                'description' => $description,
                'criticality' => $criticality,
                'reported_by' => $reporter->id,
                'reported_at' => now(),
                'status' => Panne::STATUS_SIGNALEE,
            ]);

            $this->storePhotos($panne, $photos, 'report', $reporter);

            \App\Models\ActivityLog::log(
                "Panne signalÃ©e : $description",
                $panne,
                [
                    'action_type' => 'housekeeping_report_maintenance',
                    'panne_id' => $panne->id,
                    'location_type' => $locationType,
                    'room_id' => $roomId,
                    'maintenance_area_id' => $maintenanceAreaId,
                    'criticality' => $criticality,
                ],
                'application',
                'created'
            );

            PanneIntervention::create([
                'panne_id' => $panne->id,
                'user_id' => $reporter->id,
                'action' => 'reported',
                'notes' => 'Panne signalÃ©e.',
                'created_at' => now(),
            ]);

            if ($locationType === Panne::LOCATION_ROOM && $roomId) {
                $room = Room::find($roomId);
                if ($room && $room->hotel_id === $hotelId) {
                    $newTechnicalState = $criticality === Panne::CRITICALITY_URGENT ? 'out_of_service' : 'normal';
                    $reason = $criticality === Panne::CRITICALITY_URGENT
                        ? 'Panne urgente signalée - chambre mise en invendable'
                        : 'Panne importante signalée - chambre conservée vendable';
                    $this->changeRoomState($room, ['technical_state' => $newTechnicalState], $reason);
                }
            }

            if ($locationType === Panne::LOCATION_AREA && $maintenanceAreaId) {
                $area = MaintenanceArea::find($maintenanceAreaId);
                if ($area) {
                    $area->recalculateTechnicalState();
                }
            }

            return $panne;
        });
    }

    /**
     * Passer une panne en "en cours de maintenance".
     */
    public function startMaintenance(Panne $panne, User $user, ?string $notes = null): void
    {
        $this->ensurePanneHotel($panne, $user);
        if ($panne->status !== Panne::STATUS_SIGNALEE) {
            throw new \InvalidArgumentException('Seules les pannes signalÃ©es peuvent Ãªtre mises en cours.');
        }

        DB::transaction(function () use ($panne, $user, $notes) {
            $updates = ['status' => Panne::STATUS_EN_COURS, 'technician_id' => $user->id];
            if ($panne->first_action_at === null) {
                $updates['first_action_at'] = now();
            }
            $panne->update($updates);
            
            PanneIntervention::create([
                'panne_id' => $panne->id,
                'user_id' => $user->id,
                'action' => 'started',
                'notes' => $notes ?? 'Intervention dÃ©marrÃ©e.',
                'created_at' => now(),
            ]);

            if ($panne->location_type === Panne::LOCATION_ROOM && $panne->room && $panne->isUrgent()) {
                $this->changeRoomState($panne->room, ['technical_state' => 'maintenance'], 'Intervention urgente en cours');
            }
            if ($panne->location_type === Panne::LOCATION_AREA && $panne->maintenanceArea) {
                $panne->maintenanceArea->recalculateTechnicalState();
            }
        });
    }

    /**
     * Marquer une panne comme rÃ©solue.
     */
    public function resolve(Panne $panne, User $resolver, string $resolutionNotes, ?int $durationMinutes = null, array $photos = []): void
    {
        $this->ensurePanneHotel($panne, $resolver);
        if ($panne->status === Panne::STATUS_RESOLUE) {
            throw new \InvalidArgumentException('Cette panne est dÃ©jÃ  rÃ©solue.');
        }

        $resolvedAt = now();
        if ($durationMinutes === null && $panne->first_action_at) {
            $durationMinutes = (int) $panne->first_action_at->diffInMinutes($resolvedAt);
        }

        DB::transaction(function () use ($panne, $resolver, $resolutionNotes, $durationMinutes, $resolvedAt, $photos) {
            $panne->update([
                'status' => Panne::STATUS_RESOLUE,
                'resolved_by' => $resolver->id,
                'resolved_at' => $resolvedAt,
                'resolution_notes' => $resolutionNotes,
                'duration_minutes' => $durationMinutes,
            ]);

            $this->storePhotos($panne, $photos, 'resolution', $resolver);

            PanneIntervention::create([
                'panne_id' => $panne->id,
                'user_id' => $resolver->id,
                'action' => 'resolved',
                'notes' => $resolutionNotes,
                'created_at' => now(),
            ]);

            if ($panne->location_type === Panne::LOCATION_ROOM && $panne->room && $panne->isUrgent()) {
                $this->changeRoomState($panne->room, ['technical_state' => 'normal'], 'Panne rÃ©solue');
            }
            if ($panne->location_type === Panne::LOCATION_AREA && $panne->maintenanceArea) {
                $panne->maintenanceArea->recalculateTechnicalState();
            }
        });
    }

    /**
     * Ajouter une note d'intervention (sans changer le statut).
     */
    public function addInterventionNote(Panne $panne, User $user, string $notes): void
    {
        $this->ensurePanneHotel($panne, $user);
        PanneIntervention::create([
            'panne_id' => $panne->id,
            'user_id' => $user->id,
            'action' => 'note',
            'notes' => $notes,
            'created_at' => now(),
        ]);
    }

    private function ensureHotelAccess(int $hotelId, User $user): void
    {
        if ($user->hotel_id !== null && $user->hotel_id !== $hotelId) {
            throw new \InvalidArgumentException('Cet hôtel n\'est pas accessible.');
        }
    }

    private function ensurePanneHotel(Panne $panne, User $user): void
    {
        if ($user->hotel_id === null || $panne->hotel_id !== $user->hotel_id) {
            throw new \InvalidArgumentException('Cette panne n\'appartient pas à votre hôtel.');
        }
    }

    private function ensureLocation(string $locationType, ?int $roomId, ?int $maintenanceAreaId, int $hotelId): void
    {
        if ($locationType === Panne::LOCATION_ROOM) {
            if (!$roomId || !Room::where('id', $roomId)->where('hotel_id', $hotelId)->exists()) {
                throw new \InvalidArgumentException('Chambre invalide.');
            }
        }
        if ($locationType === Panne::LOCATION_AREA) {
            if (!$maintenanceAreaId || !MaintenanceArea::where('id', $maintenanceAreaId)->where('hotel_id', $hotelId)->exists()) {
                throw new \InvalidArgumentException('Espace invalide.');
            }
        }
    }

    /**
     * @param  UploadedFile[]  $photos
     */
    private function storePhotos(Panne $panne, array $photos, string $type, User $user): void
    {
        foreach ($photos as $file) {
            if (!$file instanceof UploadedFile || !$file->isValid()) {
                continue;
            }

            $path = $file->store('pannes', 'public');

            \App\Models\PannePhoto::create([
                'panne_id' => $panne->id,
                'file_path' => $path,
                'type' => $type,
                'uploaded_by' => $user->id,
            ]);
        }
    }

    private function syncLocationTechnicalState(Panne $panne, string $state): void
    {
        if ($panne->location_type === Panne::LOCATION_ROOM && $panne->room_id) {
            $room = $panne->room;
            if ($room) {
                $this->changeRoomState(
                    $room,
                    ['technical_state' => $state],
                    "Synchronisation état technique suite à l'évolution de la panne ({$state})"
                );
            }
        }
        if ($panne->location_type === Panne::LOCATION_AREA && $panne->maintenance_area_id) {
            MaintenanceArea::where('id', $panne->maintenance_area_id)->update(['technical_state' => $state]);
        }
    }
}
