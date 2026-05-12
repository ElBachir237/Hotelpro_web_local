<?php

namespace App\Modules\Housekeeping\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HistoryController extends Controller
{
    private const ACTION_TYPES = [
        'housekeeping_cleaning_started',
        'housekeeping_cleaning_completed',
        'housekeeping_room_available',
        'housekeeping_report_maintenance',
        'housekeeping_client_linen_deposit',
        'housekeeping_lost_found_report',
        'housekeeping_area_state_updated',
    ];

    /**
     * Historique des activités personnelles de l'utilisateur service des étages (filtrable par période).
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $hotel = $user->hotel;

        if (!$hotel) {
            return redirect()->route('housekeeping.dashboard')->with('error', 'Aucun hÃ´tel assignÃ©.');
        }

        $dateDebut = $request->filled('date_debut')
            ? Carbon::parse($request->date_debut)->startOfDay()
            : now()->startOfWeek();
        $dateFin = $request->filled('date_fin')
            ? Carbon::parse($request->date_fin)->endOfDay()
            : now()->endOfDay();

        if ($dateDebut->gt($dateFin)) {
            $dateDebut = $dateFin->copy()->startOfDay();
        }

        $activities = ActivityLog::with(['causer', 'subject'])
            ->where('causer_id', $user->id)
            ->where('causer_type', get_class($user))
            ->whereBetween('created_at', [$dateDebut, $dateFin])
            ->orderByDesc('created_at')
            ->limit(500)
            ->get()
            ->filter(function ($log) {
                $props = is_array($log->properties) ? $log->properties : [];
                $type = $props['action_type'] ?? null;
                return $type && in_array($type, self::ACTION_TYPES, true);
            })
            ->values();

        $actionTypeLabels = [
            'housekeeping_cleaning_started' => 'DÃ©but nettoyage',
            'housekeeping_cleaning_completed' => 'Fin nettoyage',
            'housekeeping_room_available' => 'Chambre prÃªte',
            'housekeeping_report_maintenance' => 'Panne signalÃ©e',
            'housekeeping_client_linen_deposit' => 'DÃ©p\u00f4t linge',
            'housekeeping_lost_found_report' => 'Objet trouv\u00e9',
            'housekeeping_area_state_updated' => 'Espace technique',
        ];

        return view('housekeeping.history.index', [
            'hotel' => $hotel,
            'activities' => $activities,
            'actionTypeLabels' => $actionTypeLabels,
            'dateDebut' => $dateDebut->format('Y-m-d'),
            'dateFin' => $dateFin->format('Y-m-d'),
        ]);
    }
}
