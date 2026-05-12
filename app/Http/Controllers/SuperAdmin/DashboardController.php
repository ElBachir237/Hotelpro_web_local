<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Hotel;
use App\Models\User;
use App\Models\Reservation;
use App\Models\ActivityLog;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
	public function index()
	{
		$stats = $this->getStats();
		$recentActivities = $this->getRecentActivities();

		return view('super.dashboard', compact('stats', 'recentActivities'));
	}

	/**
	 * Rafraîchissement AJAX (polling) : stats + liste des activités récentes.
	 */
	public function refresh(Request $request)
	{
		$stats = $this->getStats();
		$recentActivities = $this->getRecentActivities();
		$recentActivitiesHtml = view('super.partials.recent-activities', ['recentActivities' => $recentActivities])->render();

		return response()->json([
			'success' => true,
			'stats' => $stats,
			'recent_activities_count' => $recentActivities->count(),
			'recent_activities_html' => $recentActivitiesHtml,
		], 200, [], JSON_UNESCAPED_UNICODE);
	}

	private function getStats(): array
	{
		return [
			'total_hotels' => Hotel::count(),
			'total_users' => User::count(),
			'total_reservations' => Reservation::withoutGlobalScopes()->count(),
			'reservations_today' => Reservation::withoutGlobalScopes()->whereDate('created_at', today())->count(),
		];
	}

	private function getRecentActivities()
	{
		return ActivityLog::with(['subject', 'causer'])
			->where('created_at', '>=', Carbon::now()->subHours(24))
			->orderBy('created_at', 'desc')
			->limit(10)
			->get();
	}
}


