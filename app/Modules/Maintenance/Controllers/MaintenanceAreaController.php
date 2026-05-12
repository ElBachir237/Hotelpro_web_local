<?php

namespace App\Modules\Maintenance\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PanneCategory;
use App\Models\PanneType;
use App\Modules\Maintenance\Models\MaintenanceArea;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class MaintenanceAreaController extends Controller
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}
    /**
     * Détermine le préfixe des routes et la route dashboard selon le contexte (réception, housekeeping, hotel, maintenance).
     */
    private function getAreaContext(Request $request): array
    {
        $name = $request->route()->getName() ?? '';
        if (str_starts_with($name, 'reception.areas')) {
            return ['areasRoutePrefix' => 'reception.areas', 'dashboardRoute' => 'reception.dashboard'];
        }
        if (str_starts_with($name, 'housekeeping.areas')) {
            return ['areasRoutePrefix' => 'housekeeping.areas', 'dashboardRoute' => 'housekeeping.dashboard'];
        }
        if (str_starts_with($name, 'hotel.areas')) {
            return ['areasRoutePrefix' => 'hotel.areas', 'dashboardRoute' => 'hotel.dashboard'];
        }
        return ['areasRoutePrefix' => 'maintenance.areas', 'dashboardRoute' => 'maintenance.dashboard'];
    }

    /**
     * Autorise les modifications d'espaces uniquement au technique et admin hôtel.
     */
    private function canManageAreas(): bool
    {
        $user = Auth::user();

        return (bool) $user && (
            $user->hasRole('maintenance')
            || $user->hasRole('hotel-admin')
            || $user->hasRole('super-admin')
        );
    }

    /**
     * Vue d'ensemble des espaces par catégorie (liens vers chaque catégorie).
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        $context = $this->getAreaContext($request);

        if (!$hotel) {
            return redirect()->route($context['dashboardRoute'])->with('error', 'Aucun hôtel assigné.');
        }

        $categoriesStats = [];
        try {
            foreach (MaintenanceArea::CATEGORIES as $key => $label) {
                $categoriesStats[$key] = [
                    'label' => $label,
                    'total' => MaintenanceArea::where('hotel_id', $hotel->id)->where('category', $key)->count(),
                    'issue' => MaintenanceArea::where('hotel_id', $hotel->id)->where('category', $key)->where('technical_state', 'issue')->count(),
                    'maintenance' => MaintenanceArea::where('hotel_id', $hotel->id)->where('category', $key)->where('technical_state', 'maintenance')->count(),
                    'out_of_service' => MaintenanceArea::where('hotel_id', $hotel->id)->where('category', $key)->where('technical_state', 'out_of_service')->count(),
                ];
            }
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route($context['dashboardRoute'])->with('error', 'Erreur base de données (table maintenance_areas ?). Exécutez : php artisan migrate');
        }

        $canManage = $this->canManageAreas();

        return view('maintenance.areas.index', compact('hotel', 'categoriesStats', 'context', 'canManage'));
    }

    /**
     * Liste des espaces d'une catégorie.
     */
    public function category(Request $request, string $category)
    {
        $user = Auth::user();
        $hotel = $user->hotel;
        $context = $this->getAreaContext($request);

        if (!$hotel) {
            return redirect()->route($context['dashboardRoute'])->with('error', 'Aucun hôtel assigné.');
        }

        if (!isset(MaintenanceArea::CATEGORIES[$category])) {
            return redirect()->route($context['areasRoutePrefix'] . '.index')->with('error', 'Catégorie invalide.');
        }

        $areas = MaintenanceArea::where('hotel_id', $hotel->id)
            ->where('category', $category)
            ->orderBy('name')
            ->get();

        $stats = [
            'total' => $areas->count(),
            'issue' => $areas->where('technical_state', 'issue')->count(),
            'maintenance' => $areas->where('technical_state', 'maintenance')->count(),
            'out_of_service' => $areas->where('technical_state', 'out_of_service')->count(),
        ];

        $categoryLabel = MaintenanceArea::CATEGORIES[$category];

        $canManage = $this->canManageAreas();

        return view('maintenance.areas.category', compact('hotel', 'category', 'categoryLabel', 'areas', 'stats', 'context', 'canManage'));
    }

    /**
     * Formulaire de création d'un espace.
     */
    public function create(Request $request, string $category)
    {
        if (! $this->canManageAreas()) {
            return redirect()->route(($this->getAreaContext($request))['areasRoutePrefix'] . '.index')
                ->with('error', 'Accès lecture seule : vous ne pouvez pas créer un espace.');
        }

        $user = Auth::user();
        $hotel = $user->hotel;
        $context = $this->getAreaContext($request);

        if (!$hotel || !isset(MaintenanceArea::CATEGORIES[$category])) {
            return redirect()->route($context['areasRoutePrefix'] . '.index')->with('error', 'Catégorie invalide.');
        }

        $categoryLabel = MaintenanceArea::CATEGORIES[$category];
        $categories = PanneCategory::where('hotel_id', $hotel->id)->orderBy('order')->orderBy('name')->get();
        $types = PanneType::where('hotel_id', $hotel->id)->with('panneCategory')->orderBy('order')->orderBy('name')->get();
        return view('maintenance.areas.create', compact('hotel', 'category', 'categoryLabel', 'context', 'categories', 'types'));
    }

    /**
     * Enregistrement d'un nouvel espace.
     */
    public function store(Request $request, string $category)
    {
        if (! $this->canManageAreas()) {
            return redirect()->route(($this->getAreaContext($request))['areasRoutePrefix'] . '.index')
                ->with('error', 'Accès lecture seule : vous ne pouvez pas modifier les espaces.');
        }

        $user = Auth::user();
        $hotel = $user->hotel;
        $context = $this->getAreaContext($request);

        if (!$hotel || !isset(MaintenanceArea::CATEGORIES[$category])) {
            return redirect()->route($context['areasRoutePrefix'] . '.index')->with('error', 'Catégorie invalide.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'floor' => 'required|string|max:50',
            'building' => 'nullable|string|max:100',
            'zone' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:1000',
            'panne_category_id' => 'nullable|exists:panne_categories,id',
            'panne_type_id' => 'nullable|exists:panne_types,id',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
            'is_active' => 'boolean',
            'display_order' => 'integer|min:0',
        ]);

        // Générer le code si vide
        if (empty($validated['code'])) {
            $prefix = strtoupper(substr($category, 0, 3));
            $count = MaintenanceArea::where('hotel_id', $hotel->id)->count() + 1;
            $validated['code'] = $prefix . '-' . str_pad($count, 3, '0', STR_PAD_LEFT);
        }

        // Vérifier l'unicité du code
        if (MaintenanceArea::where('hotel_id', $hotel->id)->where('code', $validated['code'])->exists()) {
            return redirect()->back()->withErrors(['code' => 'Ce code est déjà utilisé.'])->withInput();
        }

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $filename = 'area_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            // Utilisation du chemin absolu WAMP pour éviter les erreurs de chargement
            $destinationPath = 'C:\\wamp64\\www\\hotelpro\\public\\images';
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0777, true);
            }
            $file->move($destinationPath, $filename);
            $photoPath = '/images/' . $filename;
        }

        $area = MaintenanceArea::create([
            'hotel_id' => $hotel->id,
            'code' => $validated['code'],
            'category' => $category,
            'name' => $validated['name'],
            'floor' => $validated['floor'],
            'building' => $validated['building'] ?? null,
            'zone' => $validated['zone'] ?? null,
            'description' => $validated['description'] ?? null,
            'photo_path' => $photoPath,
            'technical_state' => MaintenanceArea::STATE_NORMAL,
            'is_active' => $request->has('is_active'),
            'display_order' => $validated['display_order'] ?? 0,
            'panne_category_id' => $validated['panne_category_id'] ?? null,
            'panne_type_id' => $validated['panne_type_id'] ?? null,
        ]);

        $categoryLabel = MaintenanceArea::CATEGORIES[$category] ?? $category;
        $this->notificationService->notifyHotelUsers(
            $hotel->id,
            'area_created',
            'Nouvel espace ajouté',
            $user->name . ' a ajouté l\'espace « ' . $area->name . ' » dans ' . $categoryLabel . '.',
            'info',
            null,
            $area,
            ['area_id' => $area->id, 'category' => $category, 'area_name' => $area->name],
            $this->areaCategoryUrl($category),
            'Voir les espaces'
        );

        return redirect()->route($context['areasRoutePrefix'] . '.category', $category)
            ->with('success', 'Espace ajouté.');
    }

    /**
     * Mise à jour d'un espace existant.
     */
    public function update(Request $request, MaintenanceArea $area)
    {
        if (! $this->canManageAreas()) {
            return redirect()->back()->with('error', 'Accès lecture seule : vous ne pouvez pas modifier les espaces.');
        }

        $user = Auth::user();
        if ($area->hotel_id !== $user->hotel_id) {
            return redirect()->back()->with('error', 'Cet espace n\'appartient pas à votre hôtel.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'floor' => 'required|string|max:50',
            'building' => 'nullable|string|max:100',
            'zone' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:1000',
            'panne_category_id' => 'nullable|exists:panne_categories,id',
            'panne_type_id' => 'nullable|exists:panne_types,id',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
            'is_active' => 'boolean',
            'display_order' => 'integer|min:0',
        ]);

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $filename = 'area_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $destinationPath = 'C:\\wamp64\\www\\hotelpro\\public\\images';
            $file->move($destinationPath, $filename);
            $validated['photo_path'] = '/images/' . $filename;
        }

        $validated['is_active'] = $request->has('is_active');
        $area->update($validated);

        return redirect()->back()->with('success', 'Espace mis à jour.');
    }

    /**
     * Mise à jour de l'état technique d'un espace.
     */
    public function updateState(Request $request, MaintenanceArea $area)
    {
        if (! $this->canManageAreas()) {
            return redirect()->back()->with('error', 'Accès lecture seule : vous ne pouvez pas modifier les espaces.');
        }

        $user = Auth::user();
        if ($area->hotel_id !== $user->hotel_id) {
            return redirect()->back()->with('error', 'Cet espace n\'appartient pas à votre hôtel.');
        }

        $request->validate([
            'technical_state' => 'required|in:normal,issue,maintenance,out_of_service',
            'notes' => 'nullable|string|max:500',
        ]);

        $area->update([
            'technical_state' => $request->technical_state,
            'notes' => $request->notes,
        ]);

        $labels = [
            'normal' => 'Normal',
            'issue' => 'Problème signalé',
            'maintenance' => 'En maintenance',
            'out_of_service' => 'Hors service',
        ];
        $stateLabel = $labels[$request->technical_state];

        \App\Models\ActivityLog::log(
            "État de l'espace {$area->name} changé en : $stateLabel",
            $area,
            [
                'action_type' => 'housekeeping_area_state_updated',
                'area_id' => $area->id,
                'area_name' => $area->name,
                'category' => $area->category,
                'technical_state' => $request->technical_state,
                'notes' => $request->notes,
            ],
            'application',
            'updated'
        );

        $icon = match ($request->technical_state) {
            'normal' => 'success',
            'issue' => 'warning',
            'maintenance' => 'info',
            'out_of_service' => 'danger',
            default => 'info',
        };
        $this->notificationService->notifyHotelUsers(
            $area->hotel_id,
            'area_state_updated',
            'État d\'espace modifié',
            $user->name . ' a mis « ' . $area->name . ' » en : ' . $stateLabel . '.',
            $icon,
            null,
            $area,
            ['area_id' => $area->id, 'category' => $area->category, 'technical_state' => $request->technical_state],
            $this->areaCategoryUrl($area->category),
            'Voir les espaces'
        );

        return redirect()->back()->with('success', "{$area->name} : {$stateLabel}.");
    }

    /**
     * Suppression d'un espace.
     */
    public function destroy(MaintenanceArea $area)
    {
        if (! $this->canManageAreas()) {
            return redirect()->back()->with('error', 'Accès lecture seule : vous ne pouvez pas supprimer les espaces.');
        }

        $user = Auth::user();
        if ($area->hotel_id !== $user->hotel_id) {
            return redirect()->back()->with('error', 'Cet espace n\'appartient pas à votre hôtel.');
        }
        $context = $this->getAreaContext(request());
        $category = $area->category;
        $categoryLabel = MaintenanceArea::CATEGORIES[$category] ?? $category;
        $areaName = $area->name;
        $area->delete();

        $this->notificationService->notifyHotelUsers(
            $user->hotel_id,
            'area_deleted',
            'Espace supprimé',
            $user->name . ' a supprimé l\'espace « ' . $areaName . ' » (' . $categoryLabel . ').',
            'danger',
            null,
            null,
            ['category' => $category, 'area_name' => $areaName],
            $this->areaCategoryUrl($category),
            'Voir les espaces'
        );

        return redirect()->route($context['areasRoutePrefix'] . '.category', $category)->with('success', 'Espace supprimé.');
    }

    /**
     * URL vers la liste des espaces de la catégorie (pour les notifications).
     */
    private function areaCategoryUrl(string $category): string
    {
        try {
            if (Route::has('hotel.areas.category')) {
                return route('hotel.areas.category', $category);
            }
            if (Route::has('maintenance.areas.category')) {
                return route('maintenance.areas.category', $category);
            }
        } catch (\Throwable $e) {
            // ignore
        }
        return url('/');
    }
}
