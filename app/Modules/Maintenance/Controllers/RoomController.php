<?php

namespace App\Modules\Maintenance\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Panne;
use App\Models\Room;
use App\Modules\Maintenance\Services\MaintenanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoomController extends Controller
{
    public function __construct(
        protected MaintenanceService $maintenanceService
    ) {}

    /**
     * Liste des chambres avec filtre par état technique (issue, maintenance, out_of_service).
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $hotel = $user->hotel;

        if (!$hotel) {
            return redirect()->route('dashboard')->with('error', 'Aucun hôtel assigné.');
        }

        $query = Room::where('hotel_id', $hotel->id)
            ->whereIn('technical_state', ['issue', 'maintenance', 'out_of_service'])
            ->with(['roomType', 'outOfServiceByUser']);

        if ($request->filled('state')) {
            $query->where('technical_state', $request->state);
        }
        if ($request->filled('floor')) {
            $query->where('floor', $request->floor);
        }

        $rooms = $query->orderBy('room_number')->get();

        $floors = Room::where('hotel_id', $hotel->id)
            ->whereNotNull('floor')
            ->distinct()
            ->pluck('floor')
            ->sort()
            ->values();

        $stats = [
            'issue' => Room::where('hotel_id', $hotel->id)->where('technical_state', 'issue')->count(),
            'maintenance' => Room::where('hotel_id', $hotel->id)->where('technical_state', 'maintenance')->count(),
            'out_of_service' => Room::where('hotel_id', $hotel->id)->where('technical_state', 'out_of_service')->count(),
            'pannes_resolues' => Panne::where('hotel_id', $hotel->id)->where('status', Panne::STATUS_RESOLUE)->count(),
        ];

        return view('maintenance.rooms.index', compact('hotel', 'rooms', 'floors', 'stats'));
    }

    /**
     * Fiche chambre : état technique + historique des pannes (Axe 4).
     */
    public function show(Request $request, Room $room)
    {
        $user = Auth::user();
        if (!$user->hotel || $room->hotel_id !== $user->hotel_id) {
            abort(404);
        }

        $room->load(['roomType', 'outOfServiceByUser']);
        $pannes = Panne::where('room_id', $room->id)
            ->with(['panneType', 'panneCategory', 'reporter', 'technician', 'photos'])
            ->orderByDesc('reported_at')
            ->paginate(10, ['*'], 'pannes_page');

        return view('maintenance.rooms.show', compact('room', 'pannes'));
    }

    /**
     * Rafraîchissement AJAX (polling) : stats + tableau des chambres.
     */
    public function refresh(Request $request)
    {
        $user = Auth::user();
        $hotel = $user?->hotel;

        if (!$hotel) {
            return response()->json(['success' => false, 'message' => 'Aucun hôtel assigné.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $query = Room::where('hotel_id', $hotel->id)
            ->whereIn('technical_state', ['issue', 'maintenance', 'out_of_service'])
            ->with(['roomType', 'outOfServiceByUser']);

        if ($request->filled('state')) {
            $query->where('technical_state', $request->state);
        }
        if ($request->filled('floor')) {
            $query->where('floor', $request->floor);
        }

        $rooms = $query->orderBy('room_number')->get();

        $stats = [
            'issue' => Room::where('hotel_id', $hotel->id)->where('technical_state', 'issue')->count(),
            'maintenance' => Room::where('hotel_id', $hotel->id)->where('technical_state', 'maintenance')->count(),
            'out_of_service' => Room::where('hotel_id', $hotel->id)->where('technical_state', 'out_of_service')->count(),
            'pannes_resolues' => Panne::where('hotel_id', $hotel->id)->where('status', Panne::STATUS_RESOLUE)->count(),
        ];

        $roomsHtml = view('maintenance.rooms.partials.grid', compact('rooms'))->render();

        return response()->json([
            'success' => true,
            'stats' => $stats,
            'rooms_count' => $rooms->count(),
            'rooms_html' => $roomsHtml,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Mise à jour de l'état technique d'une chambre.
     * Pour "hors service" : raison et période (from/until) optionnels.
     */
    public function updateTechnicalState(Request $request, Room $room)
    {
        $rules = [
            'technical_state' => 'required|in:normal,issue,maintenance,out_of_service',
            'notes' => 'nullable|string|max:500',
        ];
        if ($request->technical_state === 'out_of_service') {
            $rules['out_of_service_reason'] = 'nullable|string|max:1000';
            $rules['out_of_service_from'] = 'nullable|date';
            $rules['out_of_service_until'] = 'nullable|date|after_or_equal:out_of_service_from';
        }
        $request->validate($rules);

        $from = $request->filled('out_of_service_from') ? \Carbon\Carbon::parse($request->out_of_service_from) : null;
        $until = $request->filled('out_of_service_until') ? \Carbon\Carbon::parse($request->out_of_service_until) : null;

        try {
            $this->maintenanceService->updateTechnicalState(
                $room,
                $request->technical_state,
                Auth::user(),
                $request->notes,
                $request->out_of_service_reason,
                $from,
                $until
            );
            $label = match ($request->technical_state) {
                'normal' => 'remise en service',
                'issue' => 'pannes signalées',
                'maintenance' => 'mise en maintenance',
                'out_of_service' => 'hors service',
                default => $request->technical_state,
            };
            return redirect()->back()->with('success', "Chambre {$room->room_number} : {$label}.");
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
