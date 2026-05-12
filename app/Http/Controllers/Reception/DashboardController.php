<?php

namespace App\Http\Controllers\Reception;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Afficher le dashboard de la réception
     */
    public function index()
    {
        $user = Auth::user();
        $hotelId = $user->hotel_id;

        [$arriveesAujourdhui, $departsAujourdhui, $nouvellesDemandes, $stats] = $this->getDashboardData($hotelId);

        return view('reception.dashboard', compact(
            'arriveesAujourdhui',
            'departsAujourdhui',
            'nouvellesDemandes',
            'stats'
        ));
    }

    /**
     * Rafraîchissement AJAX (polling) : stats + blocs nouvelles demandes, arrivées, départs.
     */
    public function refresh(Request $request)
    {
        $user = Auth::user();
        $hotelId = $user->hotel_id ?? null;

        if (!$hotelId) {
            return response()->json(['success' => false, 'message' => 'Aucun hôtel assigné.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        [$arriveesAujourdhui, $departsAujourdhui, $nouvellesDemandes, $stats] = $this->getDashboardData($hotelId);

        $nouvellesDemandesHtml = $nouvellesDemandes->count() > 0
            ? view('reception.partials.dashboard-nouvelles-demandes', ['nouvellesDemandes' => $nouvellesDemandes])->render()
            : '';
        $arriveesHtml = view('reception.partials.dashboard-arrivees', ['arriveesAujourdhui' => $arriveesAujourdhui])->render();
        $departsHtml = view('reception.partials.dashboard-departs', ['departsAujourdhui' => $departsAujourdhui])->render();

        return response()->json([
            'success' => true,
            'stats' => $stats,
            'nouvelles_demandes_count' => $nouvellesDemandes->count(),
            'nouvelles_demandes_html' => $nouvellesDemandesHtml,
            'arrivees_html' => $arriveesHtml,
            'departs_html' => $departsHtml,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    private function getDashboardData(int $hotelId): array
    {
        $arriveesAujourdhui = Reservation::where('hotel_id', $hotelId)
            ->whereDate('check_in_date', today())
            ->with(['room', 'roomType'])
            ->orderBy('created_at', 'desc')
            ->get();

        $departsAujourdhui = Reservation::where('hotel_id', $hotelId)
            ->whereDate('check_out_date', today())
            ->whereIn('status', ['checked_in'])
            ->with(['room', 'roomType'])
            ->get();

        $nouvellesDemandes = Reservation::where('hotel_id', $hotelId)
            ->where('status', 'pending')
            ->with(['roomType'])
            ->latest()
            ->get();

        $stats = [
            'arrivees_aujourd_hui' => $arriveesAujourdhui->count(),
            'departs_aujourd_hui' => $departsAujourdhui->count(),
            'chambres_occupees' => Room::where('hotel_id', $hotelId)->where('status', 'occupied')->count(),
            'chambres_total' => Room::where('hotel_id', $hotelId)->count(),
            'en_attente' => $nouvellesDemandes->count(),
        ];

        return [$arriveesAujourdhui, $departsAujourdhui, $nouvellesDemandes, $stats];
    }
}
