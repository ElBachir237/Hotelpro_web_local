<?php

namespace App\Http\Controllers\Reception;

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
     * Liste du linge client (réception) : en attente de retrait ou prêt pour retrait.
     */
    public function index()
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel) {
            return redirect()->route('reception.dashboard')->with('error', 'Aucun hôtel assigné.');
        }
        $items = ClientLinen::where('hotel_id', $hotel->id)
            ->where('source', ClientLinen::SOURCE_RECEPTION)
            ->with(['room', 'reservation', 'receivedByUser', 'lines.itemType'])
            ->latest('received_at')
            ->get();
        return view('reception.client-linen.index', compact('hotel', 'items'));
    }

    /**
     * Formulaire d'enregistrement d'un dépôt de linge client à la réception.
     * Chambre (optionnel), nom client, types de linge avec quantités, notes.
     */
    public function create()
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel) {
            return redirect()->route('reception.dashboard')->with('error', 'Aucun hôtel assigné.');
        }
        $rooms = Room::where('hotel_id', $hotel->id)->orderBy('room_number')->get(['id', 'room_number', 'floor']);
        $itemTypes = LaundryItemType::where('hotel_id', $hotel->id)->orderBy('sort_order')->orderBy('name')->get();
        return view('reception.client-linen.create', compact('hotel', 'rooms', 'itemTypes'));
    }

    /**
     * Enregistrer un dépôt de linge client et notifier la buanderie.
     * Lignes : types de linge (laundry_item_type_id) avec quantités.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel) {
            return redirect()->route('reception.dashboard')->with('error', 'Aucun hôtel assigné.');
        }

        $validated = $request->validate([
            'room_id' => 'nullable|exists:rooms,id',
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
            return redirect()->back()->withErrors(['lines' => 'Indiquez au moins une ligne avec un type de linge et une quantité supérieure à 0.'])->withInput();
        }

        $typeIds = array_column($lines, 'laundry_item_type_id');
        $counts = array_count_values($typeIds);
        foreach ($counts as $id => $count) {
            if ($count > 2) {
                return redirect()->back()->withErrors(['lines' => 'Un même type de linge ne peut pas être ajouté plus de 2 fois.'])->withInput();
            }
        }

        $validTypeIds = LaundryItemType::where('hotel_id', $hotel->id)->pluck('id')->all();
        $roomId = null;
        if (!empty($validated['room_id'])) {
            $room = Room::where('id', $validated['room_id'])->where('hotel_id', $hotel->id)->first();
            if ($room) {
                $roomId = $room->id;
            }
        }

        $clientLinen = ClientLinen::create([
            'hotel_id' => $hotel->id,
            'source' => ClientLinen::SOURCE_RECEPTION,
            'room_id' => $roomId,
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
            'client_linen_reception',
            'Linge client – Réception',
            'Un client a déposé du linge à la réception (à récupérer par la buanderie).',
            'info',
            null,
            $clientLinen,
            route('laundry.client-linen.index', ['source' => 'reception']),
            'Voir le linge client – Réception'
        );

        ActivityLog::log(
            'Dépôt linge client enregistré à la réception',
            $clientLinen,
            [
                'action_type' => 'reception_client_linen_deposit',
                'hotel_name' => $hotel->name,
                'client_linen_id' => $clientLinen->id,
                'source' => $clientLinen->source,
                'client_name' => $clientLinen->client_name,
                'room_number' => $clientLinen->room->room_number ?? null,
                'sent_by_user_name' => $user->name,
                'sent_by_user_email' => $user->email,
            ],
            'application',
            'created'
        );

        return redirect()->route('reception.client-linen.index')->with('success', 'Dépôt de linge client enregistré. La buanderie a été notifiée.');
    }

    /**
     * Marquer un linge client comme « récupéré par le client » (côté réception).
     */
    public function markPickedUp(ClientLinen $clientLinen)
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel || $clientLinen->hotel_id !== $hotel->id || $clientLinen->source !== ClientLinen::SOURCE_RECEPTION) {
            abort(403, 'Accès non autorisé.');
        }
        if ($clientLinen->status === ClientLinen::STATUS_PICKED_UP) {
            return redirect()->route('reception.client-linen.index')->with('info', 'Ce linge est déjà marqué comme récupéré.');
        }
        if ($clientLinen->status !== ClientLinen::STATUS_READY_FOR_PICKUP) {
            return redirect()->route('reception.client-linen.index')->with('error', 'Vous ne pouvez marquer le linge comme récupéré que lorsqu\'il est « Prêt pour retrait client ».');
        }
        $clientLinen->update([
            'status' => ClientLinen::STATUS_PICKED_UP,
            'picked_up_at' => now(),
            'picked_up_by' => $user->id,
        ]);
        ActivityLog::log(
            'Linge client marqué récupéré par le client (réception)',
            $clientLinen,
            [
                'action_type' => 'reception_client_linen_picked_up',
                'hotel_name' => $hotel->name,
                'client_linen_id' => $clientLinen->id,
            ],
            'application',
            'updated'
        );
        return redirect()->route('reception.client-linen.index')->with('success', 'Linge client marqué comme récupéré par le client.');
    }
}
