<?php

namespace App\Http\Controllers\Reception;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Room;
use App\Models\RoomStateHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoomController extends Controller
{
    /**
     * Interface rapide de gestion des statuts de chambres (pour la réception)
     */
    public function index(Request $request)
    {
        $hotel = Auth::user()->hotel;

        [$rooms, $stats, $roomTypes, $floors] = $this->getRoomsData($request, $hotel);

        return view('reception.rooms.index', compact('hotel', 'rooms', 'roomTypes', 'floors', 'stats'));
    }

    /**
     * Rafraîchissement AJAX des chambres + statistiques (polling).
     */
    public function refresh(Request $request)
    {
        $user = Auth::user();
        $hotel = $user?->hotel;

        if (!$hotel) {
            return response()->json([
                'success' => false,
                'message' => 'Aucun hôtel associé à cet utilisateur.',
            ], 403, [], JSON_UNESCAPED_UNICODE);
        }

        [$rooms, $stats] = $this->getRoomsData($request, $hotel, includeMeta: false);

        $roomsHtml = view('reception.rooms.partials.grid', compact('rooms'))->render();

        return response()->json([
            'success' => true,
            'stats' => $stats,
            'rooms_count' => $rooms->count(),
            'rooms_html' => $roomsHtml,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Construit la liste des chambres + stats (réutilisé par index et refresh).
     */
    private function getRoomsData(Request $request, $hotel, bool $includeMeta = true): array
    {
        $query = $hotel->rooms()->with('roomType');

        // Filtres
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('room_type_id')) {
            $query->where('room_type_id', $request->room_type_id);
        }

        if ($request->filled('floor')) {
            $query->where('floor', $request->floor);
        }

        $rooms = $query->orderBy('room_number')->get();
        $roomTypes = $hotel->roomTypes()->orderBy('name')->get();

        // Obtenir les étages uniques
        $floors = $hotel->rooms()
            ->whereNotNull('floor')
            ->distinct()
            ->pluck('floor')
            ->sort()
            ->values();

        // Statistiques (status peut être : available, occupied, reserved, maintenance, cleaning, issue)
        $stats = [
            'total' => $hotel->rooms()->count(),
            'available' => $hotel->rooms()->where('status', 'available')->count(),
            'occupied' => $hotel->rooms()->where('status', 'occupied')->count(),
            'maintenance' => $hotel->rooms()->where('status', 'maintenance')->count(),
            'reserved' => $hotel->rooms()->where('status', 'reserved')->count(),
            'cleaning' => $hotel->rooms()->where('status', 'cleaning')->count(),
            'issue' => $hotel->rooms()->where('status', 'issue')->count(),
        ];

        if ($includeMeta) {
            return [$rooms, $stats, $roomTypes, $floors];
        }

        return [$rooms, $stats];
    }

    /**
     * Historique des changements d'état d'une chambre (lecture seule pour la réception).
     */
    public function history(Room $room)
    {
        $user = Auth::user();

        // Sécurité : la chambre doit appartenir à l'hôtel de l'utilisateur
        if (!$user || !$user->hotel || $room->hotel_id !== $user->hotel_id) {
            return response()->json([
                'success' => false,
                'message' => 'Cette chambre n\'appartient pas à votre hôtel.',
            ], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $occupationLabels = [
            'free' => 'Libre',
            'occupied' => 'Occupée',
            'released' => 'Libérée',
        ];

        $cleaningLabels = [
            'none' => 'Aucun',
            'pending' => 'En attente de nettoyage',
            'in_progress' => 'En cours de nettoyage',
            'done' => 'Nettoyage terminé',
        ];

        $technicalLabels = [
            'normal' => 'Normal',
            'issue' => 'Problème signalé',
            'maintenance' => 'En maintenance',
            'out_of_service' => 'Hors service',
        ];

        $history = RoomStateHistory::where('room_id', $room->id)
            ->with('user')
            ->orderByDesc('changed_at')
            ->limit(20)
            ->get()
            ->map(function (RoomStateHistory $h) use ($occupationLabels, $cleaningLabels, $technicalLabels) {
                $labels = match ($h->state_type) {
                    'occupation' => $occupationLabels,
                    'cleaning' => $cleaningLabels,
                    'technical' => $technicalLabels,
                    default => [],
                };

                $previousLabel = $labels[$h->previous_value] ?? $h->previous_value;
                $newLabel = $labels[$h->new_value] ?? $h->new_value;

                return [
                    'id' => $h->id,
                    'state_type' => $h->state_type,
                    'previous_value' => $h->previous_value,
                    'new_value' => $h->new_value,
                    'previous_label' => $previousLabel,
                    'new_label' => $newLabel,
                    'service' => $h->service,
                    'notes' => $h->notes,
                    'changed_at' => optional($h->changed_at)->toIso8601String(),
                    'changed_at_human' => optional($h->changed_at)->diffForHumans(),
                    'changed_at_full' => optional($h->changed_at)->format('d/m/Y à H:i'),
                    'user_name' => $h->user->name ?? null,
                    'user_email' => $h->user->email ?? null,
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'room' => [
                'id' => $room->id,
                'number' => $room->room_number,
                'status' => $room->status,
                'room_type' => $room->roomType->name ?? null,
                'floor' => $room->floor,
            ],
            'history' => $history,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Changer rapidement le statut d'une chambre
     */
    public function updateStatus(Request $request, Room $room)
    {
        try {
            // Nettoyer le buffer pour éviter les BOM
            if (ob_get_length()) ob_clean();
            
            // Vérifier que la chambre appartient à l'hôtel de l'utilisateur
            $user = Auth::user();
            if ($room->hotel_id !== $user->hotel_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cette chambre n\'appartient pas à votre hôtel.'
                ], 403, [], JSON_UNESCAPED_UNICODE);
            }
            
            // Vérifier les permissions : la réception ne doit plus pouvoir modifier les états,
            // on laisse cette route techniquement accessible mais bloquée (aucun rôle autorisé ici
            // puisque la gestion des états se fait désormais côté housekeeping / maintenance / admin).
            if (true) {
                return response()->json([
                    'success' => false,
                    'message' => 'La modification du statut des chambres n\'est plus autorisée depuis la réception.'
                ], 403, [], JSON_UNESCAPED_UNICODE);
            }
            
            $validated = $request->validate([
                'status' => 'required|in:available,occupied,maintenance,reserved,cleaning,issue'
            ]);
            
            $newStatus = $validated['status'];
            $updates = [];
            if ($newStatus === 'available') {
                $updates = ['occupation_state' => 'free', 'cleaning_state' => 'done', 'technical_state' => 'normal'];
            } elseif ($newStatus === 'occupied' || $newStatus === 'reserved') {
                $updates = ['occupation_state' => 'occupied', 'cleaning_state' => 'none', 'technical_state' => 'normal'];
            } elseif ($newStatus === 'cleaning') {
                $updates = ['occupation_state' => 'released', 'cleaning_state' => 'in_progress', 'technical_state' => 'normal'];
            } elseif ($newStatus === 'maintenance') {
                $updates = ['occupation_state' => 'free', 'cleaning_state' => 'none', 'technical_state' => 'maintenance'];
            } elseif ($newStatus === 'issue') {
                $updates = ['occupation_state' => 'free', 'cleaning_state' => 'none', 'technical_state' => 'issue'];
            }
            $previousTechnical = $room->technical_state ?? 'normal';
            $room->update($updates);
            $room->syncStatusFromStates();

            if (in_array($newStatus, ['issue', 'maintenance'], true)) {
                RoomStateHistory::create([
                    'room_id' => $room->id,
                    'state_type' => 'technical',
                    'previous_value' => $previousTechnical,
                    'new_value' => $newStatus === 'maintenance' ? 'maintenance' : 'issue',
                    'changed_by' => Auth::id(),
                    'service' => 'reception',
                    'notes' => $newStatus === 'issue' ? 'Problème signalé par la réception' : 'Mise en maintenance par la réception',
                    'changed_at' => now(),
                ]);
            }
            
            ActivityLog::log(
                "Statut de chambre modifié (réception) : {$room->room_number} → " . $validated['status'],
                $room,
                [
                    'action_type' => 'room_status_changed',
                    'hotel_name' => $user->hotel?->name,
                    'new_status' => $newStatus,
                    'room_number' => $room->room_number,
                ],
                'application',
                'updated'
            );
            
            $statusLabels = [
                'available' => 'Disponible',
                'occupied' => 'Occupée',
                'maintenance' => 'En maintenance',
                'reserved' => 'Réservée',
                'cleaning' => 'En nettoyage',
                'issue' => 'Problème signalé',
            ];
            
            return response()->json([
                'success' => true,
                'message' => "✅ Chambre {$room->room_number} marquée comme : {$statusLabels[$validated['status']]}",
                'status' => $validated['status']
            ], 200, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            if (ob_get_length()) ob_clean();
            return response()->json([
                'success' => false,
                'message' => 'Statut invalide. Veuillez sélectionner un statut valide.',
                'errors' => $e->errors()
            ], 422, [], JSON_UNESCAPED_UNICODE);
            
        } catch (\Exception $e) {
            if (ob_get_length()) ob_clean();
            \Log::error('Erreur updateStatus Reception RoomController', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'room_id' => $room->id ?? null,
                'user_id' => Auth::id()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour : ' . $e->getMessage()
            ], 500, [], JSON_UNESCAPED_UNICODE);
        }
    }
}

