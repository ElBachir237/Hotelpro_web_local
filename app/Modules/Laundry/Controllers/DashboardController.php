<?php

namespace App\Modules\Laundry\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Laundry\Models\LaundryCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Tableau de bord buanderie.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $hotel = $user->hotel;

        if (!$hotel) {
            return redirect()->route('dashboard')->with('error', 'Aucun hôtel assigné.');
        }

        $pendingCollections = LaundryCollection::where('hotel_id', $hotel->id)
            ->pending()
            ->with(['room', 'room.roomType', 'collectedByUser'])
            ->latest('collected_at')
            ->limit(15)
            ->get();

        $stats = [
            'pending' => LaundryCollection::where('hotel_id', $hotel->id)->pending()->count(),
            'in_wash' => LaundryCollection::where('hotel_id', $hotel->id)->inWash()->count(),
            'done_today' => LaundryCollection::where('hotel_id', $hotel->id)
                ->done()
                ->whereDate('updated_at', today())->count(),
            'total_today' => LaundryCollection::where('hotel_id', $hotel->id)
                ->whereDate('collected_at', today())->count(),
        ];

        return view('laundry.dashboard', compact('hotel', 'pendingCollections', 'stats'));
    }

    /**
     * Rafraîchissement AJAX (polling) : stats + tableau des collectes en attente.
     */
    public function refresh(Request $request)
    {
        $user = Auth::user();
        $hotel = $user?->hotel;

        if (!$hotel) {
            return response()->json(['success' => false, 'message' => 'Aucun hôtel assigné.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $pendingCollections = LaundryCollection::where('hotel_id', $hotel->id)
            ->pending()
            ->with(['room', 'room.roomType', 'collectedByUser'])
            ->latest('collected_at')
            ->limit(15)
            ->get();

        $stats = [
            'pending' => LaundryCollection::where('hotel_id', $hotel->id)->pending()->count(),
            'in_wash' => LaundryCollection::where('hotel_id', $hotel->id)->inWash()->count(),
            'done_today' => LaundryCollection::where('hotel_id', $hotel->id)
                ->done()
                ->whereDate('updated_at', today())->count(),
            'total_today' => LaundryCollection::where('hotel_id', $hotel->id)
                ->whereDate('collected_at', today())->count(),
        ];

        $pendingCollectionsHtml = view('laundry.partials.pending-collections', ['pendingCollections' => $pendingCollections])->render();

        return response()->json([
            'success' => true,
            'stats' => $stats,
            'pending_collections_count' => $pendingCollections->count(),
            'pending_collections_html' => $pendingCollectionsHtml,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
}
