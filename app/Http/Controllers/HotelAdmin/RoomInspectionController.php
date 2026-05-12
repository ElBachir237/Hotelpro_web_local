<?php

namespace App\Http\Controllers\HotelAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CleaningSession;
use App\Models\Room;
use App\Models\RoomAssignment;
use App\Models\RoomStateHistory;
use App\Modules\Housekeeping\Services\HousekeepingService;
use App\Services\CleaningAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Flux d'inspection des chambres par l'admin hôtel : liste des chambres « Prêtes »
 * (nettoyage terminé), actions Approuver (marquer disponible) / Refuser (renvoyer au nettoyage).
 */
class RoomInspectionController extends Controller
{
    public function __construct(
        protected HousekeepingService $housekeepingService,
        protected CleaningAssignmentService $assignmentService
    ) {}

    /**
     * Liste des chambres en attente d'inspection (état « Prête »).
     */
    public function index()
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel) {
            return redirect()->route('hotel.dashboard')->with('error', 'Aucun hôtel assigné.');
        }
        if (!$user->hasAnyRole(['hotel-admin', 'super-admin'])) {
            abort(403, 'Accès réservé à l\'administration de l\'hôtel.');
        }

        $readyRooms = Room::where('hotel_id', $hotel->id)
            ->where('occupation_state', 'released')
            ->where('cleaning_state', 'done')
            ->with('roomType')
            ->orderBy('room_number')
            ->get();

        return view('hotel.room-inspection.index', compact('hotel', 'readyRooms'));
    }

    /**
     * Approuver une chambre : la marquer disponible (même logique que housekeeping mark-available).
     */
    public function approve(Request $request, Room $room)
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel || $room->hotel_id !== $hotel->id) {
            if ($request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json(['success' => false, 'message' => 'Cette chambre n\'appartient pas à votre hôtel.'], 403, [], JSON_UNESCAPED_UNICODE);
            }
            return redirect()->route('hotel.room-inspection.index')->with('error', 'Chambre non trouvée.');
        }
        if (!$user->hasAnyRole(['hotel-admin', 'super-admin'])) {
            abort(403);
        }

        try {
            $validated = $request->validate(['notes' => 'nullable|string|max:1000']);
            $notes = $validated['notes'] ?? null;
            $this->housekeepingService->markRoomAvailable($room, $user, $notes ?? 'Inspection OK – marquée disponible par l\'admin.');
            ActivityLog::log(
                "Chambre {$room->room_number} approuvée (inspection) et marquée disponible",
                $room,
                ['action_type' => 'hotel_inspection_approve', 'room_number' => $room->room_number],
                'application',
                'updated'
            );
            if ($request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json(['success' => true, 'message' => "Chambre {$room->room_number} est maintenant disponible."], 200, [], JSON_UNESCAPED_UNICODE);
            }
            return redirect()->route('hotel.room-inspection.index')->with('success', "Chambre {$room->room_number} est maintenant disponible.");
        } catch (\InvalidArgumentException $e) {
            if ($request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422, [], JSON_UNESCAPED_UNICODE);
            }
            return redirect()->route('hotel.room-inspection.index')->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Refuser une chambre : renvoyer en attente de nettoyage (cleaning_state = pending).
     */
    public function refuse(Request $request, Room $room)
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel || $room->hotel_id !== $hotel->id) {
            if ($request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json(['success' => false, 'message' => 'Cette chambre n\'appartient pas à votre hôtel.'], 403, [], JSON_UNESCAPED_UNICODE);
            }
            return redirect()->route('hotel.room-inspection.index')->with('error', 'Chambre non trouvée.');
        }
        if (!$user->hasAnyRole(['hotel-admin', 'super-admin'])) {
            abort(403);
        }

        if ($room->getGlobalStatus() !== 'ready') {
            $msg = 'Seules les chambres en état « Prête » peuvent être refusées.';
            if ($request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json(['success' => false, 'message' => $msg], 422, [], JSON_UNESCAPED_UNICODE);
            }
            return redirect()->route('hotel.room-inspection.index')->withErrors(['error' => $msg]);
        }

        try {
            DB::transaction(function () use ($room, $user) {
                $previousCleaning = $room->cleaning_state ?? 'done';
                $session = CleaningSession::where('hotel_id', $room->hotel_id)
                    ->whereDate('session_date', now()->toDateString())
                    ->first();
                if ($session) {
                    RoomAssignment::where('cleaning_session_id', $session->id)
                        ->where('room_id', $room->id)
                        ->delete();
                }
                $room->update(['cleaning_state' => 'pending']);
                $room->syncStatusFromStates();
                RoomStateHistory::create([
                    'room_id' => $room->id,
                    'state_type' => 'cleaning',
                    'previous_value' => $previousCleaning,
                    'new_value' => 'pending',
                    'changed_by' => $user->id,
                    'service' => 'hotel_admin',
                    'notes' => 'Inspection refusée – à renettoyer',
                    'changed_at' => now(),
                ]);
            });
            ActivityLog::log(
                "Chambre {$room->room_number} refusée en inspection – renvoyée au nettoyage",
                $room,
                ['action_type' => 'hotel_inspection_refuse', 'room_number' => $room->room_number],
                'application',
                'updated'
            );
            if ($request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json(['success' => true, 'message' => "Chambre {$room->room_number} renvoyée au nettoyage."], 200, [], JSON_UNESCAPED_UNICODE);
            }
            return redirect()->route('hotel.room-inspection.index')->with('success', "Chambre {$room->room_number} renvoyée au nettoyage.");
        } catch (\Throwable $e) {
            if ($request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422, [], JSON_UNESCAPED_UNICODE);
            }
            return redirect()->route('hotel.room-inspection.index')->withErrors(['error' => $e->getMessage()]);
        }
    }
}
