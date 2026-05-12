<?php

namespace App\Http\Controllers\Reception;

use App\Http\Controllers\Controller;
use App\Models\FoundItem;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LostFoundController extends Controller
{
    public function index(Request $request)
    {
        $hotelId = Auth::user()->hotel_id;
        $query = FoundItem::with(['room', 'creator'])->where('hotel_id', $hotelId);

        // Filtre par source (service)
        if ($request->filled('source')) {
            $source = $request->source;
            $query->whereHas('creator', function($q) use ($source) {
                $q->role($source);
            });
        }

        // Filtre par chambre
        if ($request->filled('room')) {
            $roomNum = $request->room;
            $query->whereHas('room', function($q) use ($roomNum) {
                $q->where('room_number', 'like', "%{$roomNum}%");
            });
        }

        // Filtre par pÃ©riode
        if ($request->filled('from')) {
            $query->whereDate('found_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('found_at', '<=', $request->to);
        }

        $items = $query->orderBy('found_at', 'desc')->get();
        return view('reception.lost-found.index', compact('items'));
    }

    public function myItems(Request $request)
    {
        $user = Auth::user();
        $query = FoundItem::with(['room'])->where('created_by', $user->id);

        if ($request->filled('room')) {
            $roomNum = $request->room;
            $query->whereHas('room', function($q) use ($roomNum) {
                $q->where('room_number', 'like', "%{$roomNum}%");
            });
        }

        if ($request->filled('from')) {
            $query->whereDate('found_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('found_at', '<=', $request->to);
        }

        $items = $query->orderBy('found_at', 'desc')->get();
        
        $view = 'reception.lost-found.my-items';
        if ($user->hasRole('housekeeping')) $view = 'housekeeping.lost-found.index';
        if ($user->hasRole('laundry')) $view = 'laundry.lost-found.index';
        
        return view($view, compact('items'));
    }

    public function create()
    {
        $hotelId = Auth::user()->hotel_id;
        $rooms = Room::where('hotel_id', $hotelId)->orderBy('room_number')->get();
        return view('reception.lost-found.create', compact('rooms'));
    }

    public function store(Request $request)
    {
        $hotelId = Auth::user()->hotel_id;
        $validated = $request->validate([
            'room_id' => 'nullable|exists:rooms,id',
            'location' => 'nullable|string|max:255',
            'description' => 'required|string',
            'found_at' => 'required|date',
            'storage_location' => 'nullable|string|max:255',
            'guest_name' => 'nullable|string|max:255',
            'notes' => 'nullable|string'
        ]);

        $validated['hotel_id'] = $hotelId;
        $validated['created_by'] = Auth::id();
        $validated['status'] = 'stored';

        $foundItem = FoundItem::create($validated);

        $roomNumber = null;
        if ($foundItem->room_id) {
            $roomNumber = Room::find($foundItem->room_id)?->room_number;
        }

        // Notification aux rÃ©ceptionnistes et admins
        $reporter = Auth::user();
        $sourceLabel = $reporter->hasRole('housekeeping') ? 'Service des Ã©tages' : ($reporter->hasRole('laundry') ? 'Buanderie' : 'RÃ©ception');
        
        app(\App\Services\NotificationService::class)->notifyReception(
            $hotelId,
            'lost_found_reported',
            'Nouvel objet trouvÃ©',
            "Un objet ($foundItem->description) a Ã©tÃ© signalÃ© par $sourceLabel ($reporter->name).",
            'info',
            'search',
            $foundItem,
            route('reception.lost-found.index'),
            'Voir les objets trouvÃ©s'
        );

        \App\Models\ActivityLog::log(
            "Objet trouvÃ© enregistrÃ© par $sourceLabel ($reporter->name) : " . $foundItem->description . ($roomNumber ? " (Chambre $roomNumber)" : ""),
            $foundItem,
            [
                'action_type' => 'housekeeping_lost_found_report',
                'hotel_id' => $hotelId,
                'room_id' => $foundItem->room_id,
                'room_number' => $roomNumber,
                'location' => $foundItem->location,
                'description' => $foundItem->description,
                'found_item_id' => $foundItem->id,
            ],
            'application',
            'created'
        );

        if ($request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json(['success' => true, 'message' => 'Objet trouvÃ© enregistrÃ© avec succÃ¨s.', 'item' => $foundItem], 201);
        }

        return redirect()->route('reception.lost-found.index')->with('success', 'Objet trouvÃ© enregistrÃ© avec succÃ¨s.');
    }

    public function show(FoundItem $foundItem)
    {
        return view('reception.lost-found.show', compact('foundItem'));
    }

    public function claim(Request $request, FoundItem $foundItem)
    {
        $validated = $request->validate([
            'status' => 'required|in:claimed,returned',
            'guest_name' => 'nullable|string|max:255'
        ]);

        $foundItem->update($validated);

        return back()->with('success', 'Statut de l\'objet mis à jour.');
    }
}
