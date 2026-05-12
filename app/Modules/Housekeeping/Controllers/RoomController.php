<?php

namespace App\Modules\Housekeeping\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ChecklistItemResult;
use App\Models\ChecklistTemplate;
use App\Models\CleaningSession;
use App\Models\Panne;
use App\Models\Reservation;
use App\Models\PanneCategory;
use App\Models\PanneType;
use App\Models\Room;
use App\Models\RoomChecklist;
use App\Modules\Housekeeping\Models\HousekeepingTask;
use App\Modules\Housekeeping\Services\HousekeepingService;
use App\Modules\Maintenance\Services\PanneService;
use App\Services\CleaningAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoomController extends Controller
{
    public function __construct(
        protected HousekeepingService $housekeepingService,
        protected CleaningAssignmentService $assignmentService
    ) {}

    /**
     * Liste des chambres à nettoyer (pending + in_progress).
     */
    public function index(Request $request)
    {
        try {
            $user = Auth::user();
            
            // Si super-admin et pas d'hôtel, on prend le premier hôtel pour le test
            if (!$user->hotel_id && $user->hasRole('super-admin')) {
                $hotel = \App\Models\Hotel::first();
            } else {
                $hotel = $user->hotel;
            }

            if (!$hotel) {
                dd("ERREUR : Aucun hôtel trouvé pour cet utilisateur.", [
                    'user_id' => $user->id,
                    'hotel_id_brut' => $user->hotel_id
                ]);
            }

            // RÉACTIVATION BLOC 1 : Stats et Étages
            $floors = \App\Models\Room::where('hotel_id', $hotel->id)
                ->whereNotNull('floor')
                ->distinct()
                ->pluck('floor')
                ->sort()
                ->values();

            $stats = [
                'pending' => \App\Models\Room::where('hotel_id', $hotel->id)->where('cleaning_state', 'pending')->count(),
                'assigned' => \App\Models\Room::where('hotel_id', $hotel->id)->where('cleaning_state', 'assigned')->count(),
                'in_progress' => \App\Models\Room::where('hotel_id', $hotel->id)->where('cleaning_state', 'in_progress')->count(),
            ];

            // RÉACTIVATION BLOC 2 : Session et IDs des assignations
            $session = $this->assignmentService->getOrCreateTodaySession($hotel->id, null);
            $assignedRoomIdsToday = \App\Models\RoomAssignment::where('cleaning_session_id', $session->id)
                ->pluck('room_id');
            
            $unassignedPendingRoomIds = \App\Models\Room::where('hotel_id', $hotel->id)
                ->where('cleaning_state', 'pending')
                ->whereNotIn('id', $assignedRoomIdsToday)
                ->pluck('id')
                ->all();

            // RÉACTIVATION BLOC 3 : Données complètes (Mes chambres, Fallback, Prêtes, Pannes)
            $myAssignmentRoomIds = \App\Models\RoomAssignment::where('cleaning_session_id', $session->id)
                ->where('agent_id', $user->id)
                ->whereIn('status', [\App\Models\RoomAssignment::STATUS_ASSIGNED, \App\Models\RoomAssignment::STATUS_IN_PROGRESS])
                ->pluck('room_id')
                ->all();

            $myRooms = \App\Models\Room::where('hotel_id', $hotel->id)
                ->whereIn('id', $myAssignmentRoomIds)
                ->with(['roomType', 'hotel'])
                ->orderBy('room_number')
                ->get();

            $fallbackRooms = \App\Models\Room::where('hotel_id', $hotel->id)
                ->whereIn('id', $unassignedPendingRoomIds)
                ->with('roomType')
                ->orderBy('room_number')
                ->get();

            $readyRooms = \App\Models\Room::where('hotel_id', $hotel->id)
                ->where('cleaning_state', 'done')
                ->with('roomType')
                ->orderBy('room_number')
                ->get();

            $panneCategories = \App\Models\PanneCategory::where('hotel_id', $hotel->id)->get();
            $panneTypes = \App\Models\PanneType::where('hotel_id', $hotel->id)->get();
            $itemTypes = \App\Modules\Laundry\Models\LaundryItemType::where('hotel_id', $hotel->id)->orderBy('sort_order')->orderBy('name')->get();

            $viewName = \Route::currentRouteName() === 'housekeeping.rooms.v2' ? 'housekeeping.rooms.rooms-v2' : 'housekeeping.rooms.index';

            return view($viewName, compact(
                'hotel', 'floors', 'stats', 'readyRooms', 'unassignedPendingRoomIds', 'myRooms', 'fallbackRooms', 'panneCategories', 'panneTypes', 'itemTypes'
            ));

        } catch (\Exception $e) {
            dd("L'ERREUR RÉELLE EST ICI : " . $e->getMessage(), [
                'fichier' => $e->getFile(),
                'ligne' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Rafraîchissement AJAX (polling) : stats + grille des chambres.
     */
    public function refresh(Request $request)
    {
        $user = Auth::user();
        $hotel = $user?->hotel;

        if (!$hotel) {
            return response()->json(['success' => false, 'message' => 'Aucun hôtel assigné.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $query = Room::where('hotel_id', $hotel->id)
            ->whereIn('cleaning_state', ['pending', 'assigned', 'in_progress'])
            ->with('roomType');

        if ($request->filled('state')) {
            $query->where('cleaning_state', $request->state);
        }
        if ($request->filled('floor')) {
            $query->where('floor', $request->floor);
        }

        $rooms = $query->orderBy('room_number')->get();

        $stats = [
            'pending' => Room::where('hotel_id', $hotel->id)->where('cleaning_state', 'pending')->count(),
            'assigned' => Room::where('hotel_id', $hotel->id)->where('cleaning_state', 'assigned')->count(),
            'in_progress' => Room::where('hotel_id', $hotel->id)->where('cleaning_state', 'in_progress')->count(),
        ];

        // Même logique que dans index() pour distinguer "mes chambres" et fallback
        $session = $this->assignmentService->getOrCreateTodaySession($hotel->id, null);
        $assignedRoomIdsToday = \App\Models\RoomAssignment::where('cleaning_session_id', $session->id)->pluck('room_id');
        $unassignedPendingRoomIds = Room::where('hotel_id', $hotel->id)
            ->where('cleaning_state', 'pending')
            ->whereNotIn('id', $assignedRoomIdsToday)
            ->pluck('id')->all();

        $myAssignmentRoomIds = \App\Models\RoomAssignment::where('cleaning_session_id', $session->id)
            ->where('agent_id', $user->id)
            ->whereIn('status', [\App\Models\RoomAssignment::STATUS_ASSIGNED, \App\Models\RoomAssignment::STATUS_IN_PROGRESS])
            ->pluck('room_id')->all();

        $myRooms = $rooms->whereIn('id', $myAssignmentRoomIds);
        $fallbackRooms = $rooms->whereIn('id', $unassignedPendingRoomIds);
        $readyRooms = Room::where('hotel_id', $hotel->id)->where('cleaning_state', 'done')->with('roomType')->orderBy('room_number')->get();

        $rooms_html = view('housekeeping.rooms.partials.grid', compact(
            'myRooms', 'fallbackRooms', 'readyRooms', 'unassignedPendingRoomIds', 'stats'
        ))->render();

        return response()->json([
            'success' => true,
            'stats' => $stats,
            'rooms_count' => $myRooms->count() + $fallbackRooms->count(),
            'rooms_html' => $rooms_html,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Démarrer le nettoyage (pending → in_progress).
     */
    public function startCleaning(Room $room)
    {
        try {
            $this->housekeepingService->startCleaning($room, Auth::user());
            $user = Auth::user();
            ActivityLog::log(
                "Début de nettoyage : chambre {$room->room_number}",
                $room,
                [
                    'action_type' => 'housekeeping_cleaning_started',
                    'hotel_name' => $user->hotel?->name,
                    'room_number' => $room->room_number,
                ],
                'application',
                'updated'
            );
            $session = CleaningSession::forHotel($room->hotel_id)->forDate(now()->toDateString())->first();
            $hasChecklist = $session && RoomChecklist::where('room_id', $room->id)->where('cleaning_session_id', $session->id)->exists();
            if ($hasChecklist) {
                return redirect()->route('housekeeping.rooms.checklist', $room)->with('success', "Nettoyage démarré. Complétez la checklist puis validez.");
            }
            return redirect()->back()->with('success', "Nettoyage de la chambre {$room->room_number} démarré.");
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Axe 1 : page checklist pour une chambre en cours de nettoyage.
     */
    public function checklist(Room $room)
    {
        $user = Auth::user();
        // Vérification d'accès assouplie pour Admin Hôtel
        if ($room->hotel_id !== $user->hotel_id && !$user->hasRole('super-admin')) {
            abort(403, "Vous n'avez pas accès à cet établissement.");
        }
        if ($room->cleaning_state !== 'in_progress') {
            return redirect()->route('housekeeping.rooms.index')->with('error', 'Cette chambre n\'est pas en cours de nettoyage.');
        }

        $session = $this->assignmentService->getOrCreateTodaySession($room->hotel_id, $user->id);
        $roomChecklist = RoomChecklist::where('room_id', $room->id)->where('cleaning_session_id', $session->id)->with(['itemResults.checklistTemplate'])->first();

        if (!$roomChecklist) {
            $templates = ChecklistTemplate::where('hotel_id', $room->hotel_id)
                ->where('room_type_id', $room->room_type_id)
                ->where('active', true)
                ->orderBy('display_order')
                ->get();
            if ($templates->isNotEmpty()) {
                $roomChecklist = RoomChecklist::create([
                    'room_id' => $room->id,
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
                $roomChecklist->load(['itemResults.checklistTemplate']);
            }
        }

        return view('housekeeping.rooms.checklist', compact('room', 'roomChecklist'));
    }

    /**
     * Axe 1 : enregistrer les réponses de la checklist (cochés + notes).
     */
    public function updateChecklist(Request $request, Room $room)
    {
        $user = Auth::user();
        if ($room->hotel_id !== $user->hotel_id || $room->cleaning_state !== 'in_progress') {
            return redirect()->route('housekeeping.rooms.index')->with('error', 'Chambre invalide.');
        }

        $session = $this->assignmentService->getOrCreateTodaySession($room->hotel_id, $user->id);
        $roomChecklist = RoomChecklist::where('room_id', $room->id)->where('cleaning_session_id', $session->id)->first();
        if (!$roomChecklist) {
            return redirect()->route('housekeeping.rooms.checklist', $room)->with('error', 'Checklist introuvable.');
        }

        $items = $request->input('items', []);
        foreach ($items as $templateId => $data) {
            $result = ChecklistItemResult::where('room_checklist_id', $roomChecklist->id)
                ->where('checklist_template_id', $templateId)
                ->first();
            if ($result) {
                $result->update([
                    'checked' => !empty($data['checked']),
                    'note' => isset($data['note']) ? trim((string) $data['note']) : null,
                    'checked_at' => !empty($data['checked']) ? now() : null,
                ]);
            }
        }

        return redirect()->route('housekeeping.rooms.checklist', $room)->with('success', 'Checklist enregistrée.');
    }

    /**
     * Axe 5 fallback : prendre en charge une chambre EN_ATTENTE_NETTOYAGE non assignée (auto_assigned = true).
     */
    public function takeOver(Room $room)
    {
        try {
            $this->assignmentService->takeOverRoom($room, Auth::user());
            return redirect()->back()->with('success', "Chambre {$room->room_number} prise en charge. Vous pouvez la démarrer.");
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Terminer le nettoyage (in_progress → done, chambre disponible).
     * Option : signaler du linge client oublié en chambre (notifie la buanderie).
     */
    public function completeCleaning(Request $request, Room $room)
    {
        $validated = $request->validate([
            'notes' => 'nullable|string|max:1000',
            'client_linen_flagged' => 'nullable|boolean',
            'client_linen_description' => 'required_if:client_linen_flagged,true|nullable|string|max:1000',
        ]);
        $notes = $validated['notes'] ?? null;
        $clientLinenDescription = !empty($validated['client_linen_flagged']) && !empty(trim((string) ($validated['client_linen_description'] ?? '')))
            ? trim($validated['client_linen_description'])
            : null;
        try {
            $this->housekeepingService->completeCleaning($room, Auth::user(), $notes, $clientLinenDescription);
            $user = Auth::user();
            ActivityLog::log(
                "Nettoyage terminé : chambre {$room->room_number}",
                $room,
                [
                    'action_type' => 'housekeeping_cleaning_completed',
                    'hotel_name' => $user->hotel?->name,
                    'room_number' => $room->room_number,
                ],
                'application',
                'updated'
            );
            return redirect()->back()->with('success', "Chambre {$room->room_number} prête. Choisissez « Marquer disponible » ou « Signaler panne ».");
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Marquer une chambre "Prête" comme Disponible (avec notes optionnelles).
     */
    public function markAvailable(Request $request, Room $room)
    {
        $validated = $request->validate(['notes' => 'nullable|string|max:1000']);
        try {
            $this->housekeepingService->markRoomAvailable($room, Auth::user(), $validated['notes'] ?? null);
            ActivityLog::log(
                "Chambre {$room->room_number} marquée disponible",
                $room,
                ['action_type' => 'housekeeping_room_available', 'room_number' => $room->room_number],
                'application',
                'updated'
            );
            return redirect()->back()->with('success', "Chambre {$room->room_number} est maintenant disponible.");
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Signaler une panne sur une chambre "Prête" (en attente de maintenance). Notifie le service technique.
     */
    public function reportMaintenance(Request $request, Room $room)
    {
        $validated = $request->validate([
            'motif' => 'required|string|max:500',
            'panne_type_id' => 'required|exists:panne_types,id',
            'panne_category_id' => 'required|exists:panne_categories,id',
            'criticality' => 'required|in:important,urgent',
            'notes' => 'nullable|string|max:1000',
            'photo' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:5120',
        ]);
        if ($room->hotel_id !== Auth::user()->hotel_id) {
            if ($request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json(['success' => false, 'message' => 'Cette chambre n\'appartient pas à votre hôtel.'], 403, [], JSON_UNESCAPED_UNICODE);
            }
            return redirect()->back()->withErrors(['error' => 'Cette chambre n\'appartient pas à votre hôtel.']);
        }
        $allowed = $room->getGlobalStatus() === 'ready' || $room->cleaning_state === 'in_progress';
        if (!$allowed) {
            $msg = 'Seules les chambres en cours de nettoyage ou prêtes peuvent être signalées en panne.';
            if ($request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json(['success' => false, 'message' => $msg], 422, [], JSON_UNESCAPED_UNICODE);
            }
            return redirect()->back()->withErrors(['error' => $msg]);
        }
        try {
            $panneService = app(PanneService::class);
            $panne = $panneService->report(
                $room->hotel_id,
                (int) $validated['panne_type_id'],
                (int) $validated['panne_category_id'],
                Panne::LOCATION_ROOM,
                $room->id,
                null,
                $validated['motif'],
                Auth::user(),
                $validated['criticality'],
                $request->file('photo') ? [$request->file('photo')] : []
            );
            $panne->update([
                'custom_fields' => array_merge($panne->custom_fields ?? [], [
                    'signalement_notes' => $validated['notes'] ?? null,
                ]),
            ]);
            ActivityLog::log(
                "Panne signalée pour la chambre {$room->room_number}",
                $room,
                ['action_type' => 'housekeeping_report_maintenance', 'panne_id' => $panne->id],
                'application',
                'updated'
            );
            if ($request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json(['success' => true, 'message' => "Panne signalée pour la chambre {$room->room_number}. Le service technique a été notifié."], 200, [], JSON_UNESCAPED_UNICODE);
            }
            return redirect()->back()->with('success', "Panne signalée pour la chambre {$room->room_number}. Le service technique a été notifié.");
        } catch (\Throwable $e) {
            if ($request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422, [], JSON_UNESCAPED_UNICODE);
            }
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Nettoyage en séjour : liste des chambres occupées à nettoyer aujourd'hui.
     */
    public function dailyCleaning(Request $request)
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel) {
            return redirect()->route('dashboard')->with('error', 'Aucun hôtel assigné.');
        }

        $today = now()->toDateString();

        // Source de vérité : chambres en état "occupied" (architecture des états).
        $rooms = Room::where('hotel_id', $hotel->id)
            ->where('occupation_state', 'occupied')
            ->with('roomType')
            ->orderBy('room_number')
            ->get();

        $occupiedRoomIds = $rooms->pluck('id')->all();

        $inStayTasksByRoom = HousekeepingTask::where('hotel_id', $hotel->id)
            ->where('type', HousekeepingTask::TYPE_IN_STAY)
            ->where('planned_date', $today)
            ->whereIn('room_id', $occupiedRoomIds)
            ->get()
            ->keyBy('room_id');

        return view('housekeeping.daily-cleaning.index', compact('hotel', 'rooms', 'inStayTasksByRoom'));
    }

    /**
     * Démarrer un passage (nettoyage en séjour).
     */
    public function startInStayCleaning(Room $room)
    {
        try {
            $this->housekeepingService->startInStayCleaning($room, Auth::user());
            return redirect()->back()->with('success', "Passage en séjour démarré pour la chambre {$room->room_number}.");
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Terminer un passage (nettoyage en séjour).
     */
    public function completeInStayCleaning(Request $request, Room $room)
    {
        $notes = $request->validate(['notes' => 'nullable|string|max:1000'])['notes'] ?? null;
        try {
            $this->housekeepingService->completeInStayCleaning($room, Auth::user(), $notes);
            return redirect()->back()->with('success', "Passage en séjour terminé pour la chambre {$room->room_number}.");
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
