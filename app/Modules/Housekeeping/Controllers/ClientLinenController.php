<?php

namespace App\Modules\Housekeeping\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Room;
use App\Modules\Laundry\Models\ClientLinen;
use App\Modules\Laundry\Models\ClientLinenLine;
use App\Modules\Laundry\Models\LaundryItemType;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClientLinenController extends Controller
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * Liste du linge client (source chambre) pour l'hôtel.
     */
    public function index()
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel) {
            return redirect()->route('housekeeping.dashboard')->with('error', 'Aucun hôtel assigné.');
        }
        $items = ClientLinen::where('hotel_id', $hotel->id)
            ->where('source', ClientLinen::SOURCE_ROOM)
            ->with(['room', 'receivedByUser', 'lines.itemType'])
            ->latest('received_at')
            ->get();
        return view('housekeeping.client-linen.index', compact('hotel', 'items'));
    }

    /**
     * Formulaire d'enregistrement d'un dépôt de linge client (trouvé en chambre).
     * Chambre, nom client, types de linge avec quantités, notes.
     */
    public function create()
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel) {
            return redirect()->route('housekeeping.dashboard')->with('error', 'Aucun hôtel assigné.');
        }
        $rooms = Room::where('hotel_id', $hotel->id)->orderBy('room_number')->get(['id', 'room_number', 'floor']);
        $itemTypes = LaundryItemType::where('hotel_id', $hotel->id)->orderBy('sort_order')->orderBy('name')->get();
        return view('housekeeping.client-linen.create', compact('hotel', 'rooms', 'itemTypes'));
    }

    /**
     * Enregistrer un dépôt de linge client (source = chambre) et notifier la buanderie.
     * Lignes : types de linge avec quantités.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel) {
            return redirect()->route('housekeeping.dashboard')->with('error', 'Aucun hôtel assigné.');
        }

        $validated = $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'client_name' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'lines' => 'nullable|array',
            'lines.*.laundry_item_type_id' => 'nullable|exists:laundry_item_types,id',
            'lines.*.quantity' => 'nullable|integer|min:0',
        ]);

        $lines = array_values(array_filter($request->input('lines', []), function ($line) {
            return !empty($line['laundry_item_type_id']) && (int) ($line['quantity'] ?? 0) > 0;
        }));
        if (empty($lines)) {
            $msg = 'Indiquez au moins une ligne avec un type de linge et une quantité supérieure à 0.';
            if ($request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json(['success' => false, 'message' => $msg], 422, [], JSON_UNESCAPED_UNICODE);
            }
            return redirect()->back()->withErrors(['lines' => $msg])->withInput();
        }

        $typeIds = array_column($lines, 'laundry_item_type_id');
        $counts = array_count_values($typeIds);
        foreach ($counts as $id => $count) {
            if ($count > 2) {
                $msg = 'Un même type de linge ne peut pas être ajouté plus de 2 fois.';
                if ($request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                    return response()->json(['success' => false, 'message' => $msg], 422, [], JSON_UNESCAPED_UNICODE);
                }
                return redirect()->back()->withErrors(['lines' => $msg])->withInput();
            }
        }

        $room = Room::where('id', $validated['room_id'])->where('hotel_id', $hotel->id)->firstOrFail();
        $validTypeIds = LaundryItemType::where('hotel_id', $hotel->id)->pluck('id')->all();

        $clientLinen = ClientLinen::create([
            'hotel_id' => $hotel->id,
            'source' => ClientLinen::SOURCE_ROOM,
            'room_id' => $room->id,
            'reservation_id' => null,
            'housekeeping_task_id' => null,
            'received_at' => now(),
            'received_by' => $user->id,
            'status' => ClientLinen::STATUS_PENDING_PICKUP,
            'notes' => $validated['notes'] ?? null,
            'client_name' => $validated['client_name'] ?? null,
        ]);

        foreach ($lines as $line) {
            $itemTypeId = (int) $line['laundry_item_type_id'];
            $quantity = max(1, (int) ($line['quantity'] ?? 0));
            if (in_array($itemTypeId, $validTypeIds, true)) {
                ClientLinenLine::create([
                    'client_linen_id' => $clientLinen->id,
                    'laundry_item_type_id' => $itemTypeId,
                    'quantity' => $quantity,
                ]);
            }
        }

        $this->notificationService->notifyLaundry(
            $hotel->id,
            'client_linen_room',
            'Linge client – Chambre',
            "Linge client signalé en chambre {$room->room_number} par le service des étages (dépôt manuel).",
            'info',
            null,
            $clientLinen,
            route('laundry.client-linen.index', ['source' => 'room']),
            'Voir le linge client – Chambre'
        );

        ActivityLog::log(
            "Dépôt linge client enregistré (chambre {$room->room_number})",
            $clientLinen,
            [
                'action_type' => 'housekeeping_client_linen_deposit',
                'hotel_name' => $hotel->name,
                'room_number' => $room->room_number,
                'client_linen_id' => $clientLinen->id,
                'source' => $clientLinen->source,
                'client_name' => $clientLinen->client_name,
                'sent_by_user_name' => $user->name,
                'sent_by_user_email' => $user->email,
            ],
            'application',
            'created'
        );

        if ($request->expectsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json(['success' => true, 'message' => 'Dépôt de linge client enregistré. La buanderie a été notifiée.'], 200, [], JSON_UNESCAPED_UNICODE);
        }
        return redirect()->route('housekeeping.client-linen.index')->with('success', 'Dépôt de linge client enregistré. La buanderie a été notifiée.');
    }
}
