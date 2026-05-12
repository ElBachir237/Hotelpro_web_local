<?php

namespace App\Modules\Maintenance\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Panne;
use App\Models\PanneCategory;
use App\Models\PanneType;
use App\Models\Room;
use App\Modules\Maintenance\Models\MaintenanceArea;
use App\Modules\Maintenance\Services\PanneService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PanneController extends Controller
{
    public function __construct(
        protected PanneService $panneService
    ) {}

    /**
     * Liste des pannes par statut (onglets: signalées, en cours, résolues).
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel) {
            return redirect()->route('maintenance.dashboard')->with('error', 'Aucun hôtel assigné.');
        }

        $status = $request->get('status', Panne::STATUS_SIGNALEE);
        if (!array_key_exists($status, Panne::STATUSES)) {
            $status = Panne::STATUS_SIGNALEE;
        }

        $pannes = Panne::where('hotel_id', $hotel->id)
            ->byStatus($status)
            ->with(['panneType', 'panneCategory', 'room', 'maintenanceArea', 'reporter', 'photos'])
            ->orderByRaw("CASE WHEN criticality = 'urgent' THEN 1 WHEN criticality = 'important' THEN 2 ELSE 2 END")
            ->orderByDesc('reported_at')
            ->paginate(20);

        $counts = [
            Panne::STATUS_SIGNALEE => Panne::where('hotel_id', $hotel->id)->byStatus(Panne::STATUS_SIGNALEE)->count(),
            Panne::STATUS_EN_COURS => Panne::where('hotel_id', $hotel->id)->byStatus(Panne::STATUS_EN_COURS)->count(),
            Panne::STATUS_RESOLUE => Panne::where('hotel_id', $hotel->id)->byStatus(Panne::STATUS_RESOLUE)->count(),
        ];

        return view('maintenance.pannes.index', compact('hotel', 'pannes', 'status', 'counts'));
    }

    /**
     * Page détaillée d'une panne.
     */
    public function show(Panne $panne)
    {
        $user = Auth::user();
        if ($user->hotel_id === null || $panne->hotel_id !== $user->hotel_id) {
            abort(403, "Cette panne n'appartient pas à votre hôtel.");
        }
        $panne->load(['panneType', 'panneCategory', 'room', 'maintenanceArea', 'reporter', 'resolver', 'technician', 'interventions.user', 'reportPhotos.uploader', 'resolutionPhotos.uploader']);

        $currentReservation = null;
        $availableRoomsForRelogement = collect();
        if ($panne->location_type === Panne::LOCATION_ROOM && $panne->room_id) {
            $currentReservation = \App\Services\RelogementService::getCurrentStayForRoom($panne->room_id);
            if ($currentReservation) {
                $relogementService = app(\App\Services\RelogementService::class);
                $availableRoomsForRelogement = $relogementService->getAvailableRoomsForRelogement($currentReservation);
            }
        }

        return view('maintenance.pannes.show', compact('panne', 'currentReservation', 'availableRoomsForRelogement'));
    }

    /**
     * Formulaire de signalement d'une panne.
     */
    public function create(Request $request)
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel) {
            return redirect()->route('maintenance.dashboard')->with('error', 'Aucun hôtel assigné.');
        }

        $types = PanneType::where('hotel_id', $hotel->id)->with('panneCategory')->orderBy('order')->orderBy('name')->get();
        $rooms = Room::where('hotel_id', $hotel->id)->with('roomType')->orderBy('room_number')->get();
        $areas = MaintenanceArea::where('hotel_id', $hotel->id)->orderBy('category')->orderBy('name')->get();
        $groupedAreas = $areas->groupBy('category');

        $selectedRoom = $request->filled('room_id') ? Room::where('hotel_id', $hotel->id)->with('roomType')->find($request->room_id) : null;
        $selectedArea = $request->filled('maintenance_area_id') ? MaintenanceArea::where('hotel_id', $hotel->id)->find($request->maintenance_area_id) : null;

        return view('maintenance.pannes.create', compact('hotel', 'types', 'rooms', 'groupedAreas', 'selectedRoom', 'selectedArea'));
    }

    /**
     * Enregistrer un signalement de panne.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel) {
            return redirect()->route('maintenance.dashboard')->with('error', 'Aucun hôtel assigné.');
        }

        $request->validate([
            'panne_type_id' => [
                'required',
                Rule::exists('panne_types', 'id')->where(fn ($query) => $query->where('hotel_id', $hotel->id)),
            ],
            'panne_category_id' => [
                'required',
                Rule::exists('panne_categories', 'id')->where(fn ($query) => $query->where('hotel_id', $hotel->id)),
            ],
            'location_type' => 'required|in:room,area',
            'room_id' => [
                'required_if:location_type,room',
                'nullable',
                Rule::exists('rooms', 'id')->where(fn ($query) => $query->where('hotel_id', $hotel->id)),
            ],
            'maintenance_area_id' => [
                'required_if:location_type,area',
                'nullable',
                Rule::exists('maintenance_areas', 'id')->where(fn ($query) => $query->where('hotel_id', $hotel->id)),
            ],
            'description' => 'required|string|max:2000',
            'criticality' => ['required', Rule::in(array_keys(Panne::CRITICALITIES))],
            'photo' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:5120',
        ]);

        $roomId = $request->location_type === 'room' ? (int) $request->room_id : null;
        $areaId = $request->location_type === 'area' ? (int) $request->maintenance_area_id : null;

        try {
            $panne = $this->panneService->report(
                $hotel->id,
                (int) $request->panne_type_id,
                (int) $request->panne_category_id,
                $request->location_type,
                $roomId,
                $areaId,
                $request->description,
                $user,
                $request->input('criticality', Panne::CRITICALITY_IMPORTANT),
                $request->file('photo') ? [$request->file('photo')] : []
            );
            return redirect()->route('maintenance.pannes.show', $panne)
                ->with('success', 'Panne signalée. Elle apparaît dans la liste des pannes signalées.');
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Passer en "en cours de maintenance".
     */
    public function startMaintenance(Request $request, Panne $panne)
    {
        $user = Auth::user();
        $request->validate(['notes' => 'nullable|string|max:500']);
        try {
            $this->panneService->startMaintenance($panne, $user, $request->notes);
            return redirect()->back()->with('success', 'Panne mise en cours de maintenance.');
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Marquer comme résolue (avec note de clôture et durée optionnelles).
     */
    public function resolve(Request $request, Panne $panne)
    {
        $user = Auth::user();
        $request->validate([
            'notes' => 'required|string|max:2000',
            'duration_minutes' => 'nullable|integer|min:0',
        ]);
        try {
            $this->panneService->resolve(
                $panne,
                $user,
                $request->notes,
                $request->filled('duration_minutes') ? (int) $request->duration_minutes : null
            );
            return redirect()->back()->with('success', 'Panne marquée comme résolue.');
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Ajouter une note d'intervention.
     */
    public function addNote(Request $request, Panne $panne)
    {
        $user = Auth::user();
        $request->validate(['notes' => 'required|string|max:1000']);
        try {
            $this->panneService->addInterventionNote($panne, $user, $request->notes);
            return redirect()->back()->with('success', 'Note ajoutée.');
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Affiche la page de sélection d'une chambre pour une panne.
     */
    public function selectRoom(Request $request)
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        $rooms = Room::where('hotel_id', $hotel->id)
                     ->with('roomType')
                     ->orderBy('room_number')
                     ->get();

        return view('maintenance.pannes.select-room', [
            'rooms' => $rooms,
            'return_to' => $request->get('return_to', route('maintenance.pannes.create')),
        ]);
    }

    /**
     * Affiche la page de sélection d'un espace pour une panne.
     */
    public function selectArea(Request $request)
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        $areas = MaintenanceArea::where('hotel_id', $hotel->id)
                                ->orderBy('category')
                                ->orderBy('name')
                                ->get();
                                
        $groupedAreas = $areas->groupBy('category');

        return view('maintenance.pannes.select-area', [
            'groupedAreas' => $groupedAreas,
            'return_to' => $request->get('return_to', route('maintenance.pannes.create')),
        ]);
    }
}
