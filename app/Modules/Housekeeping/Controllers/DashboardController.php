<?php

namespace App\Modules\Housekeeping\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Housekeeping\Models\HousekeepingTask;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Tableau de bord du service des étages.
     */
    public function index()
    {
        $user = Auth::user();
        $hotel = $user->hotel;

        \Illuminate\Support\Facades\Log::info("Accès Dashboard Housekeeping - User ID: {$user->id}, Hotel ID: " . ($hotel->id ?? 'NULL'));

        if (!$hotel) {
            return redirect()->route('dashboard')->with('error', 'Aucun hôtel assigné.');
        }

        $pendingTasks = HousekeepingTask::where('hotel_id', $hotel->id)
            ->pending()
            ->with(['room', 'room.roomType'])
            ->orderBy('created_at')
            ->get();

        $inProgressTasks = HousekeepingTask::where('hotel_id', $hotel->id)
            ->inProgress()
            ->with(['room', 'room.roomType', 'assignedTo'])
            ->orderBy('started_at')
            ->get();

        $roomsPending = Room::where('hotel_id', $hotel->id)
            ->where('cleaning_state', 'pending')
            ->with('roomType')
            ->orderBy('room_number')
            ->get();

        $roomsInProgress = Room::where('hotel_id', $hotel->id)
            ->where('cleaning_state', 'in_progress')
            ->with('roomType')
            ->orderBy('room_number')
            ->get();

        $stats = [
            'pending' => $roomsPending->count(),
            'in_progress' => $roomsInProgress->count(),
            'total_tasks_today' => HousekeepingTask::where('hotel_id', $hotel->id)
                ->whereDate('created_at', today())->count(),
            'done_today' => HousekeepingTask::where('hotel_id', $hotel->id)
                ->whereDate('completed_at', today())->count(),
        ];

        return view('housekeeping.dashboard', compact('hotel', 'roomsPending', 'roomsInProgress', 'stats', 'pendingTasks', 'inProgressTasks'));
    }

    /**
     * Rafraîchissement AJAX (polling) : stats + listes à nettoyer / en cours.
     */
    public function refresh(Request $request)
    {
        $user = Auth::user();
        $hotel = $user?->hotel;

        if (!$hotel) {
            return response()->json(['success' => false, 'message' => 'Aucun hôtel assigné.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $roomsPending = Room::where('hotel_id', $hotel->id)
            ->where('cleaning_state', 'pending')
            ->with('roomType')
            ->orderBy('room_number')
            ->get();

        $roomsInProgress = Room::where('hotel_id', $hotel->id)
            ->where('cleaning_state', 'in_progress')
            ->with('roomType')
            ->orderBy('room_number')
            ->get();

        $stats = [
            'pending' => $roomsPending->count(),
            'in_progress' => $roomsInProgress->count(),
            'total_tasks_today' => HousekeepingTask::where('hotel_id', $hotel->id)->whereDate('created_at', today())->count(),
            'done_today' => HousekeepingTask::where('hotel_id', $hotel->id)->whereDate('completed_at', today())->count(),
        ];

        $roomsPendingHtml = view('housekeeping.partials.rooms-pending', ['rooms' => $roomsPending->take(10)])->render();
        $roomsInProgressHtml = view('housekeeping.partials.rooms-in-progress', ['rooms' => $roomsInProgress->take(10)])->render();

        return response()->json([
            'success' => true,
            'stats' => $stats,
            'rooms_pending_html' => $roomsPendingHtml,
            'rooms_in_progress_html' => $roomsInProgressHtml,
            'rooms_pending_count' => $roomsPending->count(),
            'rooms_in_progress_count' => $roomsInProgress->count(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
}
