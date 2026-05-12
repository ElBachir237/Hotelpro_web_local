<?php

namespace App\Http\Controllers\HotelAdmin;

use App\Http\Controllers\Controller;
use App\Models\ChecklistTemplate;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Axe 1 : configuration des points de checklist de nettoyage par type de chambre.
 * Réservé hotel-admin (permission manage-checklist-config).
 */
class ChecklistTemplateController extends Controller
{
    /**
     * Liste des points de checklist groupés par type de chambre.
     */
    public function index()
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel) {
            return redirect()->route('hotel.dashboard')->with('error', 'Aucun hôtel.');
        }

        $roomTypes = RoomType::where('hotel_id', $hotel->id)
            ->orderBy('name')
            ->get();

        $templatesByType = ChecklistTemplate::where('hotel_id', $hotel->id)
            ->with('roomType')
            ->orderBy('display_order')
            ->get()
            ->groupBy('room_type_id');

        return view('hotel.checklist-templates.index', compact('hotel', 'roomTypes', 'templatesByType'));
    }

    /**
     * Formulaire d'ajout d'un point de checklist.
     */
    public function create(Request $request)
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel) {
            return redirect()->route('hotel.dashboard')->with('error', 'Aucun hôtel.');
        }

        $roomTypes = RoomType::where('hotel_id', $hotel->id)->orderBy('name')->get();
        $preselectedRoomTypeId = $request->get('room_type_id');

        $nextOrder = ChecklistTemplate::where('hotel_id', $hotel->id)->max('display_order') + 1;

        return view('hotel.checklist-templates.create', compact('hotel', 'roomTypes', 'preselectedRoomTypeId', 'nextOrder'));
    }

    /**
     * Enregistrer un nouveau point de checklist.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel) {
            return redirect()->route('hotel.dashboard')->with('error', 'Aucun hôtel.');
        }

        $validated = $request->validate([
            'room_type_id' => 'required|exists:room_types,id',
            'label' => 'required|string|max:255',
            'is_mandatory' => 'boolean',
            'display_order' => 'nullable|integer|min:0',
            'can_add_note' => 'boolean',
            'active' => 'boolean',
        ]);

        $validated['hotel_id'] = $hotel->id;
        $validated['is_mandatory'] = $request->boolean('is_mandatory');
        $validated['can_add_note'] = $request->boolean('can_add_note');
        $validated['active'] = $request->boolean('active', true);
        $validated['display_order'] = (int) ($validated['display_order'] ?? ChecklistTemplate::where('hotel_id', $hotel->id)->max('display_order') + 1);

        ChecklistTemplate::create($validated);

        return redirect()
            ->route('hotel.checklist-templates.index')
            ->with('success', 'Point de checklist ajouté.');
    }

    /**
     * Formulaire d'édition d'un point.
     */
    public function edit(ChecklistTemplate $checklistTemplate)
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel || $checklistTemplate->hotel_id !== $hotel->id) {
            abort(404);
        }

        $roomTypes = RoomType::where('hotel_id', $hotel->id)->orderBy('name')->get();

        return view('hotel.checklist-templates.edit', compact('hotel', 'checklistTemplate', 'roomTypes'));
    }

    /**
     * Mettre à jour un point.
     */
    public function update(Request $request, ChecklistTemplate $checklistTemplate)
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel || $checklistTemplate->hotel_id !== $hotel->id) {
            abort(404);
        }

        $validated = $request->validate([
            'room_type_id' => 'required|exists:room_types,id',
            'label' => 'required|string|max:255',
            'is_mandatory' => 'boolean',
            'display_order' => 'nullable|integer|min:0',
            'can_add_note' => 'boolean',
            'active' => 'boolean',
        ]);

        $checklistTemplate->room_type_id = $validated['room_type_id'];
        $checklistTemplate->label = $validated['label'];
        $checklistTemplate->is_mandatory = $request->boolean('is_mandatory');
        $checklistTemplate->display_order = (int) ($validated['display_order'] ?? $checklistTemplate->display_order);
        $checklistTemplate->can_add_note = $request->boolean('can_add_note');
        $checklistTemplate->active = $request->boolean('active', true);
        $checklistTemplate->save();

        return redirect()
            ->route('hotel.checklist-templates.index')
            ->with('success', 'Point de checklist mis à jour.');
    }

    /**
     * Supprimer un point.
     */
    public function destroy(ChecklistTemplate $checklistTemplate)
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel || $checklistTemplate->hotel_id !== $hotel->id) {
            abort(404);
        }

        $checklistTemplate->delete();

        return redirect()
            ->route('hotel.checklist-templates.index')
            ->with('success', 'Point de checklist supprimé.');
    }
}
