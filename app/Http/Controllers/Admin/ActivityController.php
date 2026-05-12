<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $hotel = Auth::user()->hotel;
        
        $stats = [
            'total_activities'   => ActivityLog::where('properties->hotel_id', $hotel->id)->count(),
            'activities_today'   => ActivityLog::where('properties->hotel_id', $hotel->id)->whereDate('created_at', today())->count(),
            'activities_week'    => ActivityLog::where('properties->hotel_id', $hotel->id)->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'activities_month'   => ActivityLog::where('properties->hotel_id', $hotel->id)->whereMonth('created_at', now()->month)->count(),
            'unique_users'       => ActivityLog::where('properties->hotel_id', $hotel->id)->whereNotNull('causer_id')->distinct('causer_id')->count('causer_id'),
        ];

        $query = ActivityLog::with(['subject', 'causer'])
            ->where('properties->hotel_id', $hotel->id)
            ->latest();

        if ($request->filled('user_id')) {
            $query->where('causer_id', $request->user_id);
        }

        if ($request->filled('event')) {
            $query->where('event', $request->event);
        }
        
        if ($request->filled('action_type')) {
            $query->where('properties->action_type', $request->action_type);
        }
        
        if ($request->filled('action_category')) {
            $category = $request->action_category;
            if ($category === 'critical') {
                $query->whereIn('properties->action_type', [
                    'reservation_validated',
                    'reservation_rejected',
                    'reservation_checkin',
                    'reservation_checkout',
                    'price_modified',
                    'payment_received',
                    'user_deleted',
                    'data_deleted',
                ]);
            } elseif ($category === 'sensitive') {
                $query->whereIn('properties->action_type', [
                    'reservation_updated',
                    'reservation_pending',
                    'room_status_changed',
                    'user_created',
                    'user_updated',
                    'settings_changed',
                ]);
            }
        }

        if ($request->filled('date_debut')) {
            $query->whereDate('created_at', '>=', $request->date_debut);
        }

        if ($request->filled('date_fin')) {
            $query->whereDate('created_at', '<=', $request->date_fin);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('description', 'like', "%{$search}%");
        }

        $totalActivities = (clone $query)->count();
        $activities = $query->limit(10)->get();

        // Graphique des 7 derniers jours
        $driver = DB::getDriverName();
        $chartQuery = ActivityLog::where('properties->hotel_id', $hotel->id)
            ->where('created_at', '>=', now()->subDays(7));
            
        if ($driver === 'sqlite') {
            $activities_chart = $chartQuery->select(
                    DB::raw("strftime('%Y-%m-%d', created_at) as date"),
                    DB::raw('COUNT(*) as count')
                )
                ->groupBy('date')
                ->orderBy('date')
                ->get();
        } else {
            $activities_chart = $chartQuery->select(
                    DB::raw('DATE(created_at) as date'),
                    DB::raw('COUNT(*) as count')
                )
                ->groupBy('date')
                ->orderBy('date')
                ->get();
        }

        $top_users = User::select('users.id', 'users.name', 'users.email', DB::raw('COUNT(activity_logs.id) as activities_count'))
            ->join('activity_logs', 'activity_logs.causer_id', '=', 'users.id')
            ->where('users.hotel_id', $hotel->id)
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderByDesc('activities_count')
            ->limit(5)
            ->get();

        $users = User::where('hotel_id', $hotel->id)->orderBy('name')->get();
        
        $events = [
            'created' => 'Créé',
            'updated' => 'Modifié',
            'deleted' => 'Supprimé',
        ];
        
        $actionTypes = [
            'reservation_validated' => "Validation d'enregistrement",
            'reservation_rejected' => "Rejet d'enregistrement",
            'reservation_checkin' => 'Check-in',
            'reservation_checkout' => 'Check-out',
            'reservation_created' => "Création d'enregistrement",
            'reservation_pending' => 'Remise en attente',
            'reservation_updated' => "Modification d'enregistrement",
            'room_status_changed' => 'Changement statut chambre',
            'price_modified' => 'Modification de prix',
            'payment_received' => 'Paiement reçu',
            'user_created' => 'Création utilisateur',
            'user_updated' => 'Modification utilisateur',
            'user_deleted' => 'Suppression utilisateur',
            'settings_changed' => 'Changement de paramètres',
        ];
        
        $actionCategories = [
            'critical' => 'Actions Critiques',
            'sensitive' => 'Actions Sensibles',
            'normal' => 'Actions Normales',
        ];

        return view('admin.activity.index', compact(
            'stats',
            'activities',
            'totalActivities',
            'activities_chart',
            'top_users',
            'users',
            'events',
            'actionTypes',
            'actionCategories'
        ));
    }

    public function loadMore(Request $request)
    {
        try {
            $hotel = Auth::user()->hotel;
            $offset = (int) $request->get('offset', 0);
            $limit = (int) $request->get('limit', 10);
            
            $query = ActivityLog::with(['subject', 'causer'])
                ->where('properties->hotel_id', $hotel->id)
                ->latest();
        
            // Appliquer les filtres
            if ($request->filled('user_id')) {
                $query->where('causer_id', $request->user_id);
            }
            if ($request->filled('event')) {
                $query->where('event', $request->event);
            }
            if ($request->filled('action_type')) {
                $query->where('properties->action_type', $request->action_type);
            }
            if ($request->filled('date_debut')) {
                $query->whereDate('created_at', '>=', $request->date_debut);
            }
            if ($request->filled('date_fin')) {
                $query->whereDate('created_at', '<=', $request->date_fin);
            }
            if ($request->filled('search')) {
                $query->where('description', 'like', "%{$request->search}%");
            }
            
            $totalCount = (clone $query)->count();
            $activities = $query->offset($offset)->limit($limit)->get();
            $hasMore = ($offset + $limit) < $totalCount;
            
            $activitiesData = [];
            foreach ($activities as $activity) {
                $properties = is_array($activity->properties) ? $activity->properties : [];
                $activitiesData[] = [
                    'id' => $activity->id,
                    'description' => $activity->description,
                    'event' => $activity->event,
                    'created_at_human' => $activity->created_at->diffForHumans(),
                    'created_at_formatted' => $activity->created_at->format('d/m/Y à H:i:s'),
                    'causer' => [
                        'name' => $activity->causer->name ?? $properties['user_name'] ?? 'Système',
                        'email' => $activity->causer->email ?? $properties['user_email'] ?? null,
                    ],
                    'action_type' => $properties['action_type'] ?? null,
                    'properties' => $properties,
                ];
            }
            
            return response()->json([
                'activities' => $activitiesData,
                'has_more' => $hasMore,
                'next_offset' => $offset + $limit,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
