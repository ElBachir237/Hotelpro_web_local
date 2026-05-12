<?php

namespace App\Http\Controllers\Reception;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\RelogementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RelogementController extends Controller
{
    public function __construct(
        protected RelogementService $relogementService
    ) {}

    /**
     * Déloger un client (changement de chambre).
     */
    public function store(Request $request)
    {
        $request->validate([
            'reservation_id' => 'required|exists:reservations,id',
            'new_room_id' => 'required|exists:rooms,id',
            'reason' => 'required|string|in:Panne Technique,Changement de standing',
            'observation' => 'required|string|max:2000',
            'panne_id' => 'nullable|exists:pannes,id',
        ]);

        $reservation = Reservation::where('hotel_id', Auth::user()->hotel_id)->findOrFail($request->reservation_id);

        try {
            $relogement = $this->relogementService->execute(
                $reservation,
                (int) $request->new_room_id,
                $request->reason,
                Auth::user(),
                $request->observation,
                $request->panne_id ? (int) $request->panne_id : null
            );
            
            return redirect()->back()->with('success', 'Délogement effectué avec succès.');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
