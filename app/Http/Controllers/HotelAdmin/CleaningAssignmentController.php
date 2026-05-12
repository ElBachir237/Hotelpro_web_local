<?php

namespace App\Http\Controllers\HotelAdmin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Modules\Housekeeping\Services\HousekeepingService;
use App\Services\CleaningAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Axe 5 spec : assignation des chambres (à nettoyer) aux agents housekeeping.
 * Réservé hotel-admin avec permission assign-cleaning.
 */
class CleaningAssignmentController extends Controller
{
    public function __construct(
        protected CleaningAssignmentService $assignmentService,
        protected HousekeepingService $housekeepingService
    ) {}

    /**
     * Liste des chambres EN_ATTENTE_NETTOYAGE et ASSIGNEE avec bouton Assigner / Réassigner.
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

        $pendingRooms = Room::where('hotel_id', $hotel->id)
            ->where('occupation_state', 'released')
            ->where('cleaning_state', 'pending')
            ->with(['roomType'])
            ->orderBy('room_number')
            ->get();

        // Sécurisation de la récupération de session
        try {
            $session = $this->assignmentService->getOrCreateTodaySession($hotel->id, null);
            
            $assignedRoomIds = \App\Models\RoomAssignment::where('cleaning_session_id', $session->id)
                ->where('status', \App\Models\RoomAssignment::STATUS_ASSIGNED)
                ->pluck('room_id');
                
            $assignedRooms = Room::where('hotel_id', $hotel->id)
                ->whereIn('id', $assignedRoomIds)
                ->with(['roomType'])
                ->orderBy('room_number')
                ->get()
                ->map(function (Room $r) use ($session) {
                    $r->current_assignment = \App\Models\RoomAssignment::where('cleaning_session_id', $session->id)
                        ->where('room_id', $r->id)
                        ->with('agent')
                        ->first();
                    return $r;
                });

            $inProgressRooms = Room::where('hotel_id', $hotel->id)
                ->where('cleaning_state', 'in_progress')
                ->with(['roomType'])
                ->orderBy('room_number')
                ->get()
                ->map(function (Room $r) use ($session) {
                    $r->current_assignment = \App\Models\RoomAssignment::where('cleaning_session_id', $session->id)
                        ->where('room_id', $r->id)
                        ->with('agent')
                        ->first();
                    return $r;
                });
                
        } catch (\Exception $e) {
            // Fallback en cas d'erreur critique du service (ex: base de données inaccessible)
            \Illuminate\Support\Facades\Log::error("Erreur CleaningAssignmentController: " . $e->getMessage());
            $assignedRooms = collect();
            $inProgressRooms = collect();
        }

        $agentsWithCharge = $this->assignmentService->getAgentsWithCharge($hotel->id);

        return view('hotel.assignations-nettoyage', compact('hotel', 'pendingRooms', 'assignedRooms', 'agentsWithCharge', 'inProgressRooms'));
    }

    /**
     * POST : assigner une chambre à un agent.
     */
    public function assign(Request $request)
    {
        $user = Auth::user();
        if (!$user->hasAnyRole(['hotel-admin', 'super-admin'])) {
            abort(403);
        }
        
        $hotelId = $user->hotel_id;
        if (!$hotelId) {
            return redirect()->back()->withErrors(['error' => 'Votre compte n\'est associé à aucun hôtel.']);
        }

        $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'agent_id' => 'required|exists:users,id',
        ]);

        $room = Room::where('hotel_id', $hotelId)->find($request->room_id);
        if (!$room) {
            return redirect()->back()->withErrors(['error' => 'Chambre introuvable ou n\'appartient pas à votre hôtel.']);
        }

        $agent = \App\Models\User::where('id', $request->agent_id)->where('hotel_id', $hotelId)->first();
        if (!$agent) {
            return redirect()->back()->withErrors(['error' => 'Agent introuvable ou n\'appartient pas à votre hôtel.']);
        }

        try {
            $this->assignmentService->assignRoomToAgent($room, $agent, $user);
            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Chambre assignée à ' . $agent->name]);
            }
            return redirect()->route('hotel.assignations-nettoyage.index')->with('success', 'Chambre ' . $room->room_number . ' assignée à ' . $agent->name);
        } catch (\InvalidArgumentException $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * POST : désassigner une chambre (revenir en pending).
     */
    public function unassign(Request $request, Room $room)
    {
        $user = Auth::user();
        if (!$user->hasAnyRole(['hotel-admin', 'super-admin']) || $room->hotel_id !== $user->hotel_id) {
            abort(403);
        }
        try {
            $this->assignmentService->unassignRoom($room, $user);
            return redirect()->route('hotel.assignations-nettoyage.index')->with('success', 'Assignation annulée pour la chambre ' . $room->room_number);
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Axe 1 : déblocage admin – forcer la validation du nettoyage (checklist incomplète) avec note obligatoire.
     */
    public function forceCompleteCleaning(Request $request, Room $room)
    {
        $user = Auth::user();
        if (!$user->hasAnyRole(['hotel-admin', 'super-admin']) || $room->hotel_id !== $user->hotel_id) {
            abort(403);
        }
        $request->validate([
            'force_note' => 'required|string|max:2000',
        ]);
        try {
            $this->housekeepingService->completeCleaning(
                $room,
                $user,
                $request->input('notes'),
                null,
                true,
                $request->force_note,
                $user->id
            );
            return redirect()->route('hotel.assignations-nettoyage.index')->with('success', 'Chambre ' . $room->room_number . ' validée (déblocage admin).');
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Données pour le modal d'assignation (AJAX) : infos chambre + dernier client + liste agents.
     */
    public function modalData(Room $room)
    {
        $user = Auth::user();
        if (!$user->hasAnyRole(['hotel-admin', 'super-admin']) || $room->hotel_id !== $user->hotel_id) {
            abort(403);
        }
        $room->load('roomType');
        $lastGuest = $this->assignmentService->getLastGuestForRoom($room);
        $agentsWithCharge = $this->assignmentService->getAgentsWithCharge($room->hotel_id);
        return response()->json([
            'room' => [
                'id' => $room->id,
                'room_number' => $room->room_number,
                'floor' => $room->floor,
                'type' => $room->roomType?->name,
            ],
            'last_guest' => $lastGuest ? [
                'name' => $lastGuest->name,
                'checked_out_at' => $lastGuest->checked_out_at->format('d/m/Y H:i'),
            ] : null,
            'agents' => $agentsWithCharge->map(fn ($a) => [
                'id' => $a->user->id,
                'name' => $a->user->name,
                'assigned_count' => $a->assigned_count,
                'done_count' => $a->done_count,
            ]),
        ]);
    }
}
