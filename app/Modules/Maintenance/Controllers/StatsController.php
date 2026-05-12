<?php

namespace App\Modules\Maintenance\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Panne;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Axe 4 : statistiques mensuelles des pannes (par type, par chambre, délais moyens) + export CSV.
 */
class StatsController extends Controller
{
    /**
     * Page stats : sélecteur de mois + KPIs.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel) {
            return redirect()->route('maintenance.dashboard')->with('error', 'Aucun hôtel assigné.');
        }

        $month = $request->get('month', now()->format('Y-m'));
        $start = \Carbon\Carbon::parse($month . '-01')->startOfDay();
        $end = $start->copy()->endOfMonth();

        $baseQuery = fn () => Panne::where('pannes.hotel_id', $hotel->id)->whereBetween('pannes.reported_at', [$start, $end]);

        $total = $baseQuery()->count();
        $resolues = $baseQuery()->where('pannes.status', Panne::STATUS_RESOLUE)->count();
        $avecDuree = $baseQuery()->where('pannes.status', Panne::STATUS_RESOLUE)->whereNotNull('pannes.duration_minutes');
        $dureeMoy = $avecDuree->count() > 0 ? (int) round($avecDuree->avg('pannes.duration_minutes')) : null;

        $parType = $baseQuery()
            ->join('panne_types', 'pannes.panne_type_id', '=', 'panne_types.id')
            ->selectRaw('panne_types.name as name, count(*) as cnt')
            ->groupBy('panne_types.name')
            ->orderByDesc('cnt')
            ->get();

        $parChambre = $baseQuery()
            ->whereNotNull('pannes.room_id')
            ->join('rooms', 'pannes.room_id', '=', 'rooms.id')
            ->selectRaw('rooms.room_number as room, count(*) as cnt')
            ->groupBy('rooms.room_number')
            ->orderByDesc('cnt')
            ->get();

        $parCriticite = $baseQuery()
            ->selectRaw('pannes.criticality, count(*) as cnt')
            ->groupBy('pannes.criticality')
            ->get()
            ->keyBy('criticality');

        return view('maintenance.stats.index', compact(
            'hotel', 'month', 'start', 'total', 'resolues', 'dureeMoy',
            'parType', 'parChambre', 'parCriticite'
        ));
    }

    /**
     * Export CSV des pannes du mois.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        if (!$hotel) {
            abort(403);
        }

        $month = $request->get('month', now()->format('Y-m'));
        $start = \Carbon\Carbon::parse($month . '-01')->startOfDay();
        $end = $start->copy()->endOfMonth();

        $pannes = Panne::where('hotel_id', $hotel->id)
            ->whereBetween('reported_at', [$start, $end])
            ->with(['panneType', 'panneCategory', 'room', 'reporter', 'technician'])
            ->orderBy('reported_at')
            ->get();

        $filename = 'pannes_' . str_replace('-', '', $month) . '.csv';

        return response()->streamDownload(function () use ($pannes) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'ID', 'Date signalement', 'Localisation', 'Type', 'Catégorie', 'Niveau de criticité de la panne', 'Statut',
                'Signalé par', 'Technicien', 'Résolue le', 'Durée (min)', 'Note résolution',
            ], ';');
            foreach ($pannes as $p) {
                fputcsv($out, [
                    $p->id,
                    $p->reported_at->format('Y-m-d H:i'),
                    $p->location_label,
                    $p->panneType->name ?? '',
                    $p->panneCategory->name ?? '',
                    $p->criticality_label,
                    $p->status,
                    $p->reporter->name ?? '',
                    $p->technician->name ?? '',
                    $p->resolved_at?->format('Y-m-d H:i') ?? '',
                    $p->duration_minutes ?? '',
                    $p->resolution_notes ?? '',
                ], ';');
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
