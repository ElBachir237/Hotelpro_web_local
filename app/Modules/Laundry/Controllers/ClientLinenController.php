<?php

namespace App\Modules\Laundry\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Modules\Laundry\Models\ClientLinen;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClientLinenController extends Controller
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}
    /**
     * Liste du linge client (onglets Réception / Chambre), filtres par période et statut.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $hotel = $user->hotel;

        if (!$hotel) {
            return redirect()->route('dashboard')->with('error', 'Aucun hôtel assigné.');
        }

        $source = $request->get('source', 'reception');
        if (!in_array($source, ['reception', 'room'], true)) {
            $source = 'reception';
        }

        $query = ClientLinen::where('hotel_id', $hotel->id)
            ->when($source === 'reception', fn ($q) => $q->reception())
            ->when($source === 'room', fn ($q) => $q->room())
            ->with(['room', 'receivedByUser', 'pickedUpByUser', 'lines.itemType']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('received_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('received_at', '<=', $request->date_to);
        }

        $items = $query->latest('received_at')->paginate(20)->withQueryString();

        $statsReception = [
            'pending_pickup' => ClientLinen::where('hotel_id', $hotel->id)->reception()->pendingPickup()->count(),
            'total' => ClientLinen::where('hotel_id', $hotel->id)->reception()->count(),
        ];
        $statsRoom = [
            'pending_pickup' => ClientLinen::where('hotel_id', $hotel->id)->room()->pendingPickup()->count(),
            'total' => ClientLinen::where('hotel_id', $hotel->id)->room()->count(),
        ];

        return view('laundry.client-linen.index', compact('hotel', 'items', 'source', 'statsReception', 'statsRoom'));
    }

    /**
     * Mise à jour du statut d'un linge client.
     * Pour le linge d'origine réception et chambre : transitions strictes (pas de retour en arrière).
     */
    public function updateStatus(Request $request, ClientLinen $clientLinen)
    {
        $this->authorizeHotel($clientLinen);
        $request->validate([
            'status' => 'required|in:pending_pickup,at_laundry,ready_for_pickup,picked_up,sent_to_laundry',
        ]);

        // Vérification des transitions autorisées selon la source
        if ($clientLinen->source === ClientLinen::SOURCE_RECEPTION) {
            $allowed = ClientLinen::allowedNextStatusesForReception($clientLinen->status);
            if (!in_array($request->status, $allowed, true)) {
                return redirect()->back()->with('error', 'Cette transition de statut n\'est pas autorisée pour le linge reçu de la réception. Vous ne pouvez pas revenir à un état précédent.');
            }
        }

        if ($clientLinen->source === ClientLinen::SOURCE_ROOM) {
            $allowed = ClientLinen::allowedNextStatusesForRoom($clientLinen->status);
            if (!in_array($request->status, $allowed, true)) {
                return redirect()->back()->with('error', 'Cette transition de statut n\'est pas autorisée pour le linge client signalé en chambre. Vous ne pouvez pas revenir à un état précédent.');
            }
        }

        $previous = $clientLinen->status;
        $newStatus = $request->status;

        // Cas particulier : réception en buanderie (pending_pickup -> at_laundry) avec notes
        if ($previous === ClientLinen::STATUS_PENDING_PICKUP && $newStatus === ClientLinen::STATUS_AT_LAUNDRY) {
            $validatedExtra = $request->validate([
                'laundry_receive_status' => 'required|in:conform,non_conform',
                'laundry_receive_notes' => 'nullable|string|max:1000',
            ]);

            if ($validatedExtra['laundry_receive_status'] === 'non_conform' && empty($validatedExtra['laundry_receive_notes'])) {
                return redirect()->back()->withErrors([
                    'laundry_receive_notes' => 'Merci de préciser les détails de l\'écart constaté.',
                ])->withInput();
            }

            // Si conforme et aucune note renseignée, on enregistre une note par défaut \"Bien reçu\"
            $receiveNotes = $validatedExtra['laundry_receive_notes'] ?? null;
            if ($validatedExtra['laundry_receive_status'] === 'conform' && ($receiveNotes === null || trim($receiveNotes) === '')) {
                $receiveNotes = 'Bien reçu';
            }

            $clientLinen->update([
                'status' => $newStatus,
                'laundry_receive_status' => $validatedExtra['laundry_receive_status'],
                'laundry_receive_notes' => $receiveNotes,
                'laundry_received_at_laundry' => now(),
            ]);

            // Notification uniquement en cas de non-conformité
            if ($validatedExtra['laundry_receive_status'] === 'non_conform') {
                $hotelId = $clientLinen->hotel_id;
                $title = 'Écart sur un linge client reçu en buanderie';
                $message = 'Un écart a été constaté entre le linge envoyé et le linge reçu en buanderie.';

                if ($clientLinen->source === ClientLinen::SOURCE_RECEPTION) {
                    $actionUrl = route('reception.client-linen.index', ['highlight' => $clientLinen->id]);
                    // Notifier les utilisateurs de l'hôtel (dont la réception) qu'un écart a été constaté
                    $this->notificationService->notifyHotelUsers(
                        $hotelId,
                        'client_linen_non_conform_reception',
                        $title,
                        $message,
                        'warning',
                        null,
                        $clientLinen,
                        [
                            'client_linen_id' => $clientLinen->id,
                            'source' => 'reception',
                            'notes' => $validatedExtra['laundry_receive_notes'] ?? null,
                        ],
                        $actionUrl,
                        'Voir le linge client'
                    );
                } else {
                    $actionUrl = route('housekeeping.client-linen.index', ['highlight' => $clientLinen->id]);
                    // source = room : notifier le service des étages
                    $this->notificationService->notifyHousekeeping(
                        $hotelId,
                        'client_linen_non_conform_room',
                        $title,
                        $message,
                        'warning',
                        null,
                        $clientLinen,
                        $actionUrl,
                        'Voir le linge client'
                    );
                }
            }
        } else {
            // Autres changements de statut standard
            $clientLinen->update(['status' => $newStatus]);
        }

        if ($newStatus === ClientLinen::STATUS_PICKED_UP) {
            $clientLinen->update([
                'picked_up_at' => now(),
                'picked_up_by' => Auth::id(),
            ]);
        }

        // Charger les infos utiles pour la traçabilité
        $clientLinen->loadMissing(['room', 'receivedByUser', 'lines']);
        $totalQuantity = $clientLinen->lines?->sum('quantity') ?? 0;

        // Description plus lisible que les codes de statuts
        $statusLabels = ClientLinen::statusLabels();
        $fromLabel = $statusLabels[$previous] ?? $previous;
        $toLabel = $statusLabels[$newStatus] ?? $newStatus;

        if ($previous === ClientLinen::STATUS_AT_LAUNDRY && $newStatus === ClientLinen::STATUS_SENT_TO_LAUNDRY) {
            $description = "Linge client #{$clientLinen->id} envoyé en lavage (quantité envoyée : {$totalQuantity})";
        } elseif ($previous === ClientLinen::STATUS_PENDING_PICKUP && $newStatus === ClientLinen::STATUS_AT_LAUNDRY) {
            // Réception en buanderie
            if ($clientLinen->laundry_receive_status === 'conform') {
                $description = "Linge client #{$clientLinen->id} reçu en buanderie (quantité reçue conforme : {$totalQuantity})";
            } else {
                $description = "Linge client #{$clientLinen->id} reçu en buanderie avec écart (quantité envoyée : {$totalQuantity}, voir remarque)";
            }
        } else {
            $description = "Linge client #{$clientLinen->id} : {$fromLabel} → {$toLabel} (quantité envoyée : {$totalQuantity})";
        }

        ActivityLog::log(
            $description,
            $clientLinen,
            [
                'action_type' => 'laundry_client_linen_status_changed',
                'hotel_name' => Auth::user()->hotel?->name,
                'client_linen_id' => $clientLinen->id,
                'source' => $clientLinen->source,
                'status_from' => $previous,
                'status_to' => $newStatus,
                'room_number' => $clientLinen->room->room_number ?? null,
                'client_name' => $clientLinen->client_name,
                'sent_by_user_name' => $clientLinen->receivedByUser->name ?? null,
                'sent_by_user_email' => $clientLinen->receivedByUser->email ?? null,
                'laundry_receive_status' => $clientLinen->laundry_receive_status,
                'laundry_receive_notes' => $clientLinen->laundry_receive_notes,
                'total_quantity' => $totalQuantity,
            ],
            'application',
            'updated'
        );

        return redirect()->back()->with('success', 'Statut mis à jour.');
    }

    private function authorizeHotel(ClientLinen $clientLinen): void
    {
        if (Auth::user()->hotel_id !== $clientLinen->hotel_id) {
            abort(403, 'Ce linge client n\'appartient pas à votre hôtel.');
        }
    }
}
