<?php

namespace App\Http\Controllers\HotelAdmin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\RoomType;
use App\Models\Room;
use App\Services\ReservationStatusService;
use App\Services\ClientNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ReservationController extends Controller
{
    protected ReservationStatusService $statusService;
    protected ClientNotificationService $clientNotificationService;

    public function __construct(ReservationStatusService $statusService, ClientNotificationService $clientNotificationService)
    {
        $this->statusService = $statusService;
        $this->clientNotificationService = $clientNotificationService;
    }

    public function index(Request $request)
    {
        $hotel = Auth::user()->hotel;
        
        if (!$hotel) {
            abort(404, 'Aucun hôtel assigné');
        }
        
        $query = $hotel->reservations();

        // Historique: par défaut on n'affiche que les 24 dernières heures.
        // Dès qu'un filtre/recherche est appliqué, on garde l'accès à tout l'historique.
        $hasFilters = $request->filled('status')
            || $request->filled('type')
            || $request->filled('search')
            || $request->filled('date_from')
            || $request->filled('date_to')
            || $request->boolean('include_archived');

        if (! $hasFilters) {
            $query->where('created_at', '>=', now()->subDay());
        }

        // Filtres
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        
        // Filtre par type de réservation (individuel/groupe)
        if ($request->filled('type')) {
            if ($request->type === 'groupe') {
                $query->group();
            } elseif ($request->type === 'individuel') {
                $query->individual();
            }
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('id', $search)
                    ->orWhere('data->nom', 'like', "%{$search}%")
                    ->orWhere('data->prenom', 'like', "%{$search}%")
                    ->orWhere('data->email', 'like', "%{$search}%")
                    ->orWhere('data->telephone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('check_in_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('check_in_date', '<=', $request->date_to);
        }
        
        $reservations = $query->with(['room', 'roomType'])->latest()->paginate(15);
        
        // Optimisation des stats : une seule requête d'agrégation au lieu de 8
        $statsRaw = Reservation::where('hotel_id', $hotel->id)
            ->selectRaw("
                count(*) as total,
                count(case when status = 'pending' then 1 end) as pending,
                count(case when status = 'validated' then 1 end) as validated,
                count(case when status = 'checked_in' then 1 end) as checked_in,
                count(case when status = 'checked_out' then 1 end) as checked_out,
                count(case when status = 'rejected' then 1 end) as rejected,
                count(case when group_code is null then 1 end) as individual,
                count(case when group_code is not null then 1 end) as group_count
            ")->first();

        $stats = [
            'total' => $statsRaw->total,
            'pending' => $statsRaw->pending,
            'validated' => $statsRaw->validated,
            'checked_in' => $statsRaw->checked_in,
            'checked_out' => $statsRaw->checked_out,
            'rejected' => $statsRaw->rejected,
            'individual' => $statsRaw->individual,
            'group' => $statsRaw->group_count,
        ];
        
        return view('hotel.reservations.index', compact('reservations', 'hotel', 'stats'));
    }

    public function show($id)
    {
        $hotel = Auth::user()->hotel;
        
        $reservation = Reservation::with(['hotel', 'identityDocument', 'signature', 'room', 'roomType'])
            ->where('hotel_id', $hotel->id)
            ->findOrFail($id);
        
        $formConfig = new \App\Services\FormConfigService($hotel);
        
        return view('hotel.reservations.show', compact('reservation', 'formConfig'));
    }

    public function validateReservation($id)
    {
        $hotel = Auth::user()->hotel;
        $reservation = Reservation::withoutGlobalScopes()->find($id);

        if (!$reservation) {
            abort(404);
        }
        if ($reservation->hotel_id !== $hotel->id) {
            abort(403, 'Cet enregistrement n\'appartient pas à votre hôtel.');
        }
        
        // Valider la transition vers validated
        $validation = $this->statusService->validateTransition($reservation, 'validated');
        
        if (!$validation['allowed']) {
            return back()->withErrors(['error' => $validation['message']]);
        }
        
        $reservation->update([
            'status' => 'validated',
            'validated_at' => now(),
            'validated_by' => Auth::id(),
        ]);
        
        // Marquer la chambre comme réservée (pas encore occupée) si une chambre est assignée
        if ($reservation->room_id && $reservation->room) {
            $room = $reservation->room;
            $room->update(['occupation_state' => 'reserved']);
            $room->syncStatusFromStates();
        }
        
        // Envoyer les notifications client (email / SMS / WhatsApp selon config super-admin)
        try {
            $this->clientNotificationService->sendReservationValidated($reservation);
        } catch (\Exception $e) {
            Log::error('Erreur envoi notification validation client', [
                'reservation_id' => $reservation->id,
                'error' => $e->getMessage(),
            ]);
        }
        
        // Générer la fiche de police (synchrone)
        try {
            $policeSheetService = app(\App\Services\PoliceSheetService::class);
            $policeSheetService->generateAndStore($reservation);
        } catch (\Exception $e) {
            Log::error('Erreur génération fiche de police', [
                'reservation_id' => $reservation->id,
                'error' => $e->getMessage()
            ]);
        }
        
        // Logger l'activité critique
        \App\Models\ActivityLog::log(
            'Enregistrement validé - N°' . str_pad($reservation->id, 7, '0', STR_PAD_LEFT),
            $reservation,
            [
                'action_type' => 'reservation_validated',
                'reservation_id' => $reservation->id,
                'client_name' => $reservation->client_full_name,
                'hotel_name' => $reservation->hotel->name ?? null,
                'room_number' => $reservation->room->room_number ?? null,
            ],
            'reservation',
            'updated'
        );
        
        return redirect()->route('hotel.reservations.index')->with('success', 'Enregistrement validé avec succès. Un email de confirmation a été envoyé au client.');
    }

    public function reject(Request $request, $id)
    {
        $hotel = Auth::user()->hotel;
        $reservation = Reservation::withoutGlobalScopes()->find($id);

        if (!$reservation) {
            abort(404);
        }
        if ($reservation->hotel_id !== $hotel->id) {
            abort(403, 'Cet enregistrement n\'appartient pas à votre hôtel.');
        }
        
        // Valider la transition vers rejected
        $validation = $this->statusService->validateTransition($reservation, 'rejected');
        
        if (!$validation['allowed']) {
            return back()->withErrors(['error' => $validation['message']]);
        }
        
        $reason = $request->input('reason', null);
        
        $reservation->update([
            'status' => 'rejected',
            'validated_by' => Auth::id(),
        ]);
        
        // Libérer la chambre si elle était réservée (retour à available)
        if ($reservation->room_id && $reservation->room) {
            $reservation->room->updateStatus('available');
        }
        
        // Envoyer les notifications client (email / SMS / WhatsApp selon config super-admin)
        try {
            $this->clientNotificationService->sendReservationRejected($reservation, $reason ?? '');
        } catch (\Exception $e) {
            Log::error('Erreur envoi notification rejet client', [
                'reservation_id' => $reservation->id,
                'error' => $e->getMessage(),
            ]);
        }
        
        // Logger l'activité critique
        \App\Models\ActivityLog::log(
            'Enregistrement rejeté - N°' . str_pad($reservation->id, 7, '0', STR_PAD_LEFT),
            $reservation,
            [
                'action_type' => 'reservation_rejected',
                'reservation_id' => $reservation->id,
                'client_name' => $reservation->client_full_name,
                'hotel_name' => $reservation->hotel->name ?? null,
                'reason' => $reason,
            ],
            'reservation',
            'updated'
        );
        
        return redirect()->route('hotel.reservations.index')->with('success', 'Enregistrement rejeté. Un email a été envoyé au client.');
    }

    public function edit($id)
    {
        $hotel = Auth::user()->hotel;
        
        $reservation = Reservation::where('hotel_id', $hotel->id)->findOrFail($id);

        // Bloquer l'accès au formulaire si la réservation n'est pas en attente
        if ($reservation->status !== 'pending') {
            return redirect()->route('hotel.reservations.show', $reservation)
                ->withErrors([
                    'error' => 'Cet enregistrement est validé ou traité et ne peut plus être modifié.'
                ]);
        }
        
        $roomTypes = $hotel->roomTypes()
            ->where('is_available', true)
            ->with(['rooms' => function($query) {
                $query->where('status', 'available')
                      ->orderBy('room_number')
                      ->orderBy('number');
            }])
            ->get();
        
        $rooms = $hotel->rooms()
            ->where('status', 'available')
            ->with('roomType')
            ->orderBy('room_number')
            ->orderBy('number')
            ->get();
        
        $reservation->load(['hotel', 'identityDocument', 'signature', 'room', 'roomType']);
        
        return view('hotel.reservations.edit', compact('reservation', 'hotel', 'roomTypes', 'rooms'));
    }

    public function update(Request $request, $id)
    {
        $hotel = Auth::user()->hotel;
        
        $reservation = Reservation::where('hotel_id', $hotel->id)->findOrFail($id);

        // Bloquer toute modification si le statut n'est pas "pending"
        if ($reservation->status !== 'pending') {
            return back()->withErrors([
                'error' => 'Cet enregistrement est validé ou traité et ne peut plus être modifié.'
            ]);
        }
        
        // Validation des données
        $validated = $request->validate([
            // Type de réservation
            'type_reservation' => 'required|in:Individuel,Groupe',
            'nom_groupe' => 'required_if:type_reservation,groupe|nullable|string|max:255',
            'code_groupe' => 'required_if:type_reservation,groupe|nullable|string|max:100',
            
            // Informations personnelles
            'type_piece_identite' => 'required|string|max:50',
            'numero_piece_identite' => 'required|string|max:100',
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'sexe' => 'required|in:Masculin,Féminin',
            'date_naissance' => 'required|date|before:10 years ago',
            'lieu_naissance' => 'required|string|max:255',
            'nationalite' => 'required|string|max:255',
            
            // Coordonnées
            'adresse' => 'nullable|string|max:500',
            'telephone' => 'required|string|max:20',
            'email' => 'required|email|max:255',
            'profession' => 'nullable|string|max:255',
            
            // Séjour
            'venant_de' => 'nullable|string|max:255',
            'date_arrivee' => 'required|date|after_or_equal:today',
            'heure_arrivee' => 'nullable|date_format:H:i',
            'date_depart' => 'required|date|after:date_arrivee',
            'nombre_nuits' => 'nullable|integer|min:1',
            'nombre_adultes' => 'required|integer|min:1|max:20',
            'nombre_enfants' => 'nullable|integer|min:0|max:20',
            'type_chambre' => 'required|string|max:255',
            'room_type_id' => 'nullable|exists:room_types,id',
            'room_id' => 'nullable|exists:rooms,id',
            'preferences' => 'nullable|string|max:1000',
        ]);
        
        // Préparer les données pour la mise à jour
        $reservationData = [
            'type_reservation' => $request->type_reservation,
            'nom_groupe' => $request->nom_groupe,
            'code_groupe' => $request->code_groupe,
            'type_piece_identite' => $request->type_piece_identite,
            'numero_piece_identite' => $request->numero_piece_identite,
            'nom' => $request->nom,
            'prenom' => $request->prenom,
            'sexe' => $request->sexe,
            'date_naissance' => $request->date_naissance,
            'lieu_naissance' => $request->lieu_naissance,
            'nationalite' => $request->nationalite,
            'adresse' => $request->adresse,
            'telephone' => $request->telephone,
            'email' => $request->email,
            'profession' => $request->profession,
            'venant_de' => $request->venant_de,
            'date_arrivee' => $request->date_arrivee,
            'heure_arrivee' => $request->heure_arrivee,
            'date_depart' => $request->date_depart,
            'nombre_nuits' => $request->nombre_nuits,
            'nombre_adultes' => $request->nombre_adultes,
            'nombre_enfants' => $request->nombre_enfants ?? 0,
            'type_chambre' => $request->type_chambre,
            'preferences' => $request->preferences,
        ];
        
        // Ajouter les accompagnants si présents
        if ($request->nombre_adultes >= 2) {
            $accompagnants = [];
            for ($i = 1; $i < $request->nombre_adultes; $i++) {
                if ($request->has("accompagnant_nom_$i") || $request->has("accompagnant_prenom_$i")) {
                    $accompagnants[] = [
                        'nom' => $request->input("accompagnant_nom_$i"),
                        'prenom' => $request->input("accompagnant_prenom_$i"),
                    ];
                }
            }
            $reservationData['accompagnants'] = $accompagnants;
        }
        
        // Mettre à jour la réservation
        $reservation->update([
            'data' => $reservationData,
            'group_code' => $request->type_reservation === 'groupe' ? $request->code_groupe : null,
            'room_type_id' => $request->room_type_id ?? null,
            'room_id' => $request->room_id ?? null,
            'check_in_date' => $request->date_arrivee,
            'check_out_date' => $request->date_depart,
        ]);
        
        Log::info('Réservation modifiée', [
            'reservation_id' => $reservation->id,
            'modified_by' => Auth::id(),
        ]);
        
        return redirect()->route('hotel.reservations.show', $reservation->id)
            ->with('success', 'Enregistrement modifié avec succès');
    }
}
