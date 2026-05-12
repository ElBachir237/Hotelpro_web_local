<?php

namespace App\Http\Controllers\HotelAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
	public function index()
	{
		$hotel = Auth::user()->hotel;

		if (!$hotel) {
			abort(404, 'Aucun hôtel assigné');
		}

		$stats = $this->getStats($hotel);
		$recentReservations = $this->getRecentReservations($hotel);

		return view('hotel.dashboard', compact('stats', 'recentReservations', 'hotel'));
	}

	/**
	 * Rafraîchissement AJAX (polling) : stats + tableau des enregistrements récents.
	 */
	public function refresh(Request $request)
	{
		$hotel = Auth::user()->hotel;

		if (!$hotel) {
			return response()->json(['success' => false, 'message' => 'Aucun hôtel assigné.'], 403, [], JSON_UNESCAPED_UNICODE);
		}

		$stats = $this->getStats($hotel);
		$recentReservations = $this->getRecentReservations($hotel);
		$recentReservationsHtml = view('hotel.partials.recent-reservations', ['recentReservations' => $recentReservations])->render();

		return response()->json([
			'success' => true,
			'stats' => $stats,
			'recent_reservations_count' => $recentReservations->count(),
			'recent_reservations_html' => $recentReservationsHtml,
		], 200, [], JSON_UNESCAPED_UNICODE);
	}

	private function getStats($hotel): array
	{
		$reservationStats = $hotel->reservations()
			->selectRaw('
				COUNT(*) as total,
				SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending,
				SUM(CASE WHEN status = "validated" THEN 1 ELSE 0 END) as validated,
				SUM(CASE WHEN status = "rejected" THEN 1 ELSE 0 END) as rejected,
				SUM(CASE WHEN status = "checked_in" THEN 1 ELSE 0 END) as checked_in,
				SUM(CASE WHEN json_extract(data, "$.type_reservation") = "Groupe" THEN 1 ELSE 0 END) as groups
			')
			->first();

		$roomStats = $hotel->rooms()
			->selectRaw('
				SUM(CASE WHEN status = "available" THEN 1 ELSE 0 END) as available,
				SUM(CASE WHEN status = "occupied" THEN 1 ELSE 0 END) as occupied
			')
			->first();

		return [
			'total' => $reservationStats->total ?? 0,
			'pending' => $reservationStats->pending ?? 0,
			'validated' => $reservationStats->validated ?? 0,
			'rejected' => $reservationStats->rejected ?? 0,
			'checked_in' => $reservationStats->checked_in ?? 0,
			'groups' => $reservationStats->groups ?? 0,
			'rooms_available' => $roomStats->available ?? 0,
			'rooms_occupied' => $roomStats->occupied ?? 0,
		];
	}

	private function getRecentReservations($hotel)
	{
		return $hotel->reservations()->with(['room', 'roomType'])->latest()->limit(10)->get();
	}
}


