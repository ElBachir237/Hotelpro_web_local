<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboard;
use App\Http\Controllers\HotelAdmin\DashboardController as HotelAdminDashboard;
use App\Http\Controllers\Reception\DashboardController as ReceptionDashboard;
use App\Http\Controllers\HotelAdmin\QrController;
use App\Http\Controllers\PublicFormController;

// Routes de diagnostic uniquement en environnement local.
if (app()->environment('local')) {
    Route::get('/_check', function () {
        return response()->json([
            'ok' => true,
            'message' => 'Laravel HotelPro répond correctement.',
            'base_path' => base_path(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    })->name('debug.check');
}

Route::get('/', function () {
    return redirect()->route('login');
});

// Changement de langue (stocké en session, redirection vers la page précédente ou dashboard)
Route::get('/locale/{locale}', function (string $locale) {
    $supported = \App\Http\Middleware\SetLocale::supportedLocales();
    if (! in_array($locale, $supported, true)) {
        abort(400, 'Locale not supported');
    }
    session()->put('locale', $locale);
    return redirect()->back();
})->name('locale.switch');

// Redirection dynamique après login
Route::get('/dashboard', function () {
    $user = auth()->user();
    if (!$user) return redirect()->route('login');
    if ($user->hasRole('super-admin')) return redirect()->route('super.dashboard');
    if ($user->hasRole('hotel-admin')) return redirect()->route('hotel.dashboard');
    if ($user->hasRole('receptionist')) return redirect()->route('reception.dashboard');
    if ($user->hasRole('housekeeping')) return redirect()->route('housekeeping.dashboard');
    if ($user->hasRole('laundry')) return redirect()->route('laundry.dashboard');
    if ($user->hasRole('maintenance')) return redirect()->route('maintenance.dashboard');
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'role:super-admin'])->prefix('super')->name('super.')->group(function () {
    Route::get('/', [SuperAdminDashboard::class, 'index'])->name('dashboard');
    Route::get('/refresh', [SuperAdminDashboard::class, 'refresh'])->name('dashboard.refresh');
    
    // Hotels management
    Route::resource('hotels', \App\Http\Controllers\SuperAdmin\HotelController::class)->except(['create', 'edit']);
    Route::post('hotels/delete-multiple', [\App\Http\Controllers\SuperAdmin\HotelController::class, 'destroyMultiple'])->name('hotels.destroy-multiple');
    Route::get('hotels/{hotel}/room-types', [\App\Http\Controllers\SuperAdmin\HotelController::class, 'getRoomTypes'])->name('hotels.room-types');
    
    // Buanderie par hôtel
    Route::get('hotels/{hotel}/laundry-item-types', [\App\Http\Controllers\SuperAdmin\LaundryItemTypeController::class, 'index'])->name('hotels.laundry-item-types.index');
    Route::post('hotels/{hotel}/laundry-item-types', [\App\Http\Controllers\SuperAdmin\LaundryItemTypeController::class, 'store'])->name('hotels.laundry-item-types.store');
    Route::put('hotels/{hotel}/laundry-item-types/{laundryItemType}', [\App\Http\Controllers\SuperAdmin\LaundryItemTypeController::class, 'update'])->name('hotels.laundry-item-types.update');
    Route::delete('hotels/{hotel}/laundry-item-types/{laundryItemType}', [\App\Http\Controllers\SuperAdmin\LaundryItemTypeController::class, 'destroy'])->name('hotels.laundry-item-types.destroy');
    
    Route::get('notifications', [\App\Http\Controllers\SuperAdmin\HotelNotificationController::class, 'index'])->name('notifications.index');
    Route::get('modules', [\App\Http\Controllers\SuperAdmin\HotelController::class, 'modulesIndex'])->name('modules.index');
    Route::put('hotels/{hotel}/modules', [\App\Http\Controllers\SuperAdmin\HotelController::class, 'updateModules'])->name('hotels.modules.update');
    Route::get('hotels/{hotel}/notifications', [\App\Http\Controllers\SuperAdmin\HotelNotificationController::class, 'show'])->name('hotels.notifications.show');
    Route::put('hotels/{hotel}/notifications', [\App\Http\Controllers\SuperAdmin\HotelNotificationController::class, 'update'])->name('hotels.notifications.update');
    
    Route::get('hotels/{hotel}/design', [\App\Http\Controllers\SuperAdmin\HotelDesignController::class, 'show'])->name('hotels.design');
    Route::put('hotels/{hotel}/design', [\App\Http\Controllers\SuperAdmin\HotelDesignController::class, 'update'])->name('hotels.design.update');
    
    Route::post('hotels/{hotel}/design/fields', [\App\Http\Controllers\SuperAdmin\HotelDesignController::class, 'storeField'])->name('hotels.design.fields.store');
    Route::put('hotels/{hotel}/design/fields/{formField}', [\App\Http\Controllers\SuperAdmin\HotelDesignController::class, 'updateField'])->name('hotels.design.fields.update');
    Route::delete('hotels/{hotel}/design/fields/{formField}', [\App\Http\Controllers\SuperAdmin\HotelDesignController::class, 'destroyField'])->name('hotels.design.fields.destroy');
    Route::post('hotels/{hotel}/design/fields/delete-multiple', [\App\Http\Controllers\SuperAdmin\HotelDesignController::class, 'destroyMultipleFields'])->name('hotels.design.fields.destroy-multiple');
    
    Route::resource('users', \App\Http\Controllers\SuperAdmin\UserController::class);
    Route::post('users/delete-multiple', [\App\Http\Controllers\SuperAdmin\UserController::class, 'destroyMultiple'])->name('users.destroy-multiple');
    
    Route::get('/forms', [\App\Http\Controllers\SuperAdmin\FormFieldController::class, 'index'])->name('forms.index');
    
    // MISSING ROUTE RESTORED
    Route::get('/reservations', [\App\Http\Controllers\SuperAdmin\ReservationController::class, 'index'])->name('reservations.index');
    Route::get('/reservations/{id}', [\App\Http\Controllers\SuperAdmin\ReservationController::class, 'show'])->name('reservations.show');
    Route::post('/reservations/delete-multiple', [\App\Http\Controllers\SuperAdmin\ReservationController::class, 'destroyMultiple'])->name('reservations.destroy-multiple');
    
    Route::get('/activity', [\App\Http\Controllers\SuperAdmin\ActivityController::class, 'index'])->name('activity');
    Route::get('/activity/load-more', [\App\Http\Controllers\SuperAdmin\ActivityController::class, 'loadMore'])->name('activity.load-more');
    Route::get('/reports', [\App\Http\Controllers\SuperAdmin\ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/hotel/{hotel}', [\App\Http\Controllers\SuperAdmin\ReportController::class, 'hotel'])->name('reports.hotel');
    
    Route::get('/hotel-data', [\App\Http\Controllers\SuperAdmin\HotelDataController::class, 'index'])->name('hotel-data.index');
    Route::get('/hotel-data/{hotel}', [\App\Http\Controllers\SuperAdmin\HotelDataController::class, 'show'])->name('hotel-data.show');
    Route::post('/hotel-data/{hotel}/reset', [\App\Http\Controllers\SuperAdmin\HotelDataController::class, 'reset'])->name('hotel-data.reset');
    Route::post('/hotel-data/{hotel}/purge', [\App\Http\Controllers\SuperAdmin\HotelDataController::class, 'purge'])->name('hotel-data.purge');
    Route::get('/hotel-data/{hotel}/export', [\App\Http\Controllers\SuperAdmin\HotelDataController::class, 'export'])->name('hotel-data.export');
    Route::post('/hotel-data/{hotel}/import', [\App\Http\Controllers\SuperAdmin\HotelDataController::class, 'import'])->name('hotel-data.import');
    
    Route::get('/optimization', [\App\Http\Controllers\SuperAdmin\OptimizationController::class, 'index'])->name('optimization.index');
    Route::get('/optimization/stats', [\App\Http\Controllers\SuperAdmin\OptimizationController::class, 'getStats'])->name('optimization.stats');
    Route::post('/optimization/clear-caches', [\App\Http\Controllers\SuperAdmin\OptimizationController::class, 'clearCaches'])->name('optimization.clear-caches');
    Route::post('/optimization/optimize-database', [\App\Http\Controllers\SuperAdmin\OptimizationController::class, 'optimizeDatabase'])->name('optimization.optimize-database');
    Route::post('/optimization/clean-old-data', [\App\Http\Controllers\SuperAdmin\OptimizationController::class, 'cleanOldData'])->name('optimization.clean-old-data');
    Route::post('/optimization/full', [\App\Http\Controllers\SuperAdmin\OptimizationController::class, 'fullOptimization'])->name('optimization.full');
    
    Route::get('/ui-settings', [\App\Http\Controllers\Super\UiSettingController::class, 'index'])->name('ui-settings.index');
    Route::put('/ui-settings', [\App\Http\Controllers\Super\UiSettingController::class, 'update'])->name('ui-settings.update');
    Route::post('/ui-settings/reset', [\App\Http\Controllers\Super\UiSettingController::class, 'reset'])->name('ui-settings.reset');
    
    Route::get('/settings', [\App\Http\Controllers\Admin\SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [\App\Http\Controllers\Admin\SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/reset', [\App\Http\Controllers\Admin\SettingsController::class, 'reset'])->name('settings.reset');
    Route::post('/settings/clear-cache', [\App\Http\Controllers\Admin\SettingsController::class, 'clearCache'])->name('settings.clear-cache');
    Route::get('/settings/impression', [\App\Http\Controllers\SettingController::class, 'index'])->name('settings.impression');
    Route::put('/settings/impression', [\App\Http\Controllers\SettingController::class, 'update'])->name('settings.impression.update');
    Route::post('/settings/impression/reset', [\App\Http\Controllers\SettingController::class, 'reset'])->name('settings.impression.reset');
    
    Route::get('/database', [\App\Http\Controllers\SuperAdmin\DatabaseController::class, 'index'])->name('database.index');
    Route::get('/database/export', [\App\Http\Controllers\SuperAdmin\DatabaseController::class, 'exportGlobal'])->name('database.export');
    Route::post('/database/purge', [\App\Http\Controllers\SuperAdmin\DatabaseController::class, 'purgeGlobal'])->name('database.purge');
    Route::post('/database/import', [\App\Http\Controllers\SuperAdmin\DatabaseController::class, 'importGlobal'])->name('database.import');
});

Route::middleware(['auth', 'reception.or.admin', 'hotel.access'])->prefix('hotel')->name('hotel.')->group(function () {
    Route::get('/reservations', [\App\Http\Controllers\HotelAdmin\ReservationController::class, 'index'])->name('reservations.index');
    Route::get('/reservations/{id}', [\App\Http\Controllers\HotelAdmin\ReservationController::class, 'show'])->name('reservations.show');
    Route::get('/reservations/{id}/edit', [\App\Http\Controllers\HotelAdmin\ReservationController::class, 'edit'])->name('reservations.edit');
    Route::put('/reservations/{id}', [\App\Http\Controllers\HotelAdmin\ReservationController::class, 'update'])->name('reservations.update');
    Route::post('/reservations/{id}/validate', [\App\Http\Controllers\HotelAdmin\ReservationController::class, 'validateReservation'])->name('reservations.validate');
    Route::post('/reservations/{id}/reject', [\App\Http\Controllers\HotelAdmin\ReservationController::class, 'reject'])->name('reservations.reject');
});

Route::middleware(['auth', 'role:hotel-admin', 'hotel.access'])->prefix('hotel')->name('hotel.')->group(function () {
    Route::get('/', [HotelAdminDashboard::class, 'index'])->name('dashboard');
    Route::get('/refresh', [HotelAdminDashboard::class, 'refresh'])->name('dashboard.refresh');
    Route::get('/qr', [QrController::class, 'show'])->name('qr');
    Route::get('/qr/download', [QrController::class, 'download'])->name('qr.download');
    
    Route::get('/calendar', [\App\Http\Controllers\HotelAdmin\CalendarController::class, 'index'])->name('calendar');
    Route::get('/calendar/reservations', [\App\Http\Controllers\HotelAdmin\CalendarController::class, 'getReservations'])->name('calendar.reservations');
    
    Route::get('/activity', [\App\Http\Controllers\Admin\ActivityController::class, 'index'])->name('activity');
    Route::get('/activity/load-more', [\App\Http\Controllers\Admin\ActivityController::class, 'loadMore'])->name('activity.load-more');
    
    Route::resource('room-types', \App\Http\Controllers\HotelAdmin\RoomTypeController::class);
    Route::patch('/room-types/{roomType}/toggle', [\App\Http\Controllers\HotelAdmin\RoomTypeController::class, 'toggleAvailability'])->name('room-types.toggle');
    
    Route::resource('rooms', \App\Http\Controllers\HotelAdmin\RoomController::class);
    Route::post('rooms/delete-multiple', [\App\Http\Controllers\HotelAdmin\RoomController::class, 'destroyMultiple'])->name('rooms.destroy-multiple');
    Route::get('/rooms-bulk/create', [\App\Http\Controllers\HotelAdmin\RoomController::class, 'bulkCreate'])->name('rooms.bulk-create');
    Route::post('/rooms-bulk/store', [\App\Http\Controllers\HotelAdmin\RoomController::class, 'bulkStore'])->name('rooms.bulk-store');
    Route::patch('/rooms/{room}/status', [\App\Http\Controllers\HotelAdmin\RoomController::class, 'updateStatus'])->name('rooms.update-status');

    // Inspection des chambres prêtes (approuver / refuser)
    Route::get('/room-inspection', [\App\Http\Controllers\HotelAdmin\RoomInspectionController::class, 'index'])->name('room-inspection.index');
    Route::post('/room-inspection/{room}/approve', [\App\Http\Controllers\HotelAdmin\RoomInspectionController::class, 'approve'])->name('room-inspection.approve');
    Route::post('/room-inspection/{room}/refuse', [\App\Http\Controllers\HotelAdmin\RoomInspectionController::class, 'refuse'])->name('room-inspection.refuse');
    
    // Assignations de nettoyage (Accessible hotel-admin et super-admin)
    Route::middleware(['role:hotel-admin|super-admin'])->group(function() {
        Route::get('/cleaning-assignments', [\App\Http\Controllers\HotelAdmin\CleaningAssignmentController::class, 'index'])->name('cleaning-assignments.index');
        Route::get('/assignations-nettoyage', [\App\Http\Controllers\HotelAdmin\CleaningAssignmentController::class, 'index'])->name('assignations-nettoyage.index');
        Route::post('/cleaning-assignments/assign', [\App\Http\Controllers\HotelAdmin\CleaningAssignmentController::class, 'assign'])->name('cleaning-assignments.assign');
        Route::post('/assignations-nettoyage/assign', [\App\Http\Controllers\HotelAdmin\CleaningAssignmentController::class, 'assign'])->name('assignations-nettoyage.assign');
        Route::post('/cleaning-assignments/{room}/unassign', [\App\Http\Controllers\HotelAdmin\CleaningAssignmentController::class, 'unassign'])->name('cleaning-assignments.unassign');
        Route::post('/assignations-nettoyage/{room}/unassign', [\App\Http\Controllers\HotelAdmin\CleaningAssignmentController::class, 'unassign'])->name('assignations-nettoyage.unassign');
        Route::post('/cleaning-assignments/{room}/force-complete', [\App\Http\Controllers\HotelAdmin\CleaningAssignmentController::class, 'forceCompleteCleaning'])->name('cleaning-assignments.force-complete');
        Route::post('/assignations-nettoyage/{room}/force-complete', [\App\Http\Controllers\HotelAdmin\CleaningAssignmentController::class, 'forceCompleteCleaning'])->name('assignations-nettoyage.force-complete');
        Route::get('/cleaning-assignments/modal-data/{room}', [\App\Http\Controllers\HotelAdmin\CleaningAssignmentController::class, 'modalData'])->name('cleaning-assignments.modal-data');
        Route::get('/assignations-nettoyage/modal-data/{room}', [\App\Http\Controllers\HotelAdmin\CleaningAssignmentController::class, 'modalData'])->name('assignations-nettoyage.modal-data');
    });
    
    if (app()->environment('local')) {
        Route::get('/debug/check-access-cleaning-assignments', function (\Illuminate\Http\Request $request) {
            $user = auth()->user();
            return response()->json(['user_id' => $user?->id]);
        })->name('debug.check-access-cleaning-assignments');
    }

    Route::resource('checklist-templates', \App\Http\Controllers\HotelAdmin\ChecklistTemplateController::class)->names('checklist-templates');
    Route::get('/daily-reports', [\App\Http\Controllers\HotelAdmin\DailyReportController::class, 'index'])->name('daily-reports.index');
    Route::get('/daily-reports/{daily_report}', [\App\Http\Controllers\HotelAdmin\DailyReportController::class, 'show'])->name('daily-reports.show');
    
    Route::get('/areas', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'index'])->name('areas.index');
    Route::get('/areas/{category}', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'category'])->name('areas.category');
    Route::get('/areas/{category}/create', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'create'])->name('areas.create');
    Route::post('/areas/{category}', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'store'])->name('areas.store');
    Route::post('/area/{area}/state', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'updateState'])->name('areas.update-state');
    Route::delete('/area/{area}', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'destroy'])->name('areas.destroy');
    
    Route::get('/settings/impression', [\App\Http\Controllers\SettingController::class, 'index'])->name('settings.impression');
    Route::put('/settings/impression', [\App\Http\Controllers\SettingController::class, 'update'])->name('settings.impression.update');
    Route::post('/settings/impression/reset', [\App\Http\Controllers\SettingController::class, 'reset'])->name('settings.impression.reset');
    Route::get('/settings/notifications', [\App\Http\Controllers\HotelAdmin\HotelNotificationController::class, 'show'])->name('notifications.show');
    Route::put('/settings/notifications', [\App\Http\Controllers\HotelAdmin\HotelNotificationController::class, 'update'])->name('notifications.update');
});

Route::middleware(['auth', 'reception.or.admin', 'hotel.access'])->prefix('reception')->name('reception.')->group(function () {
    Route::get('/', [ReceptionDashboard::class, 'index'])->name('dashboard');
    Route::get('/refresh', [ReceptionDashboard::class, 'refresh'])->name('dashboard.refresh');
    Route::get('/reservations', [\App\Http\Controllers\Reception\ReservationController::class, 'index'])->name('reservations.index');
    Route::get('/reservations/{id}', [\App\Http\Controllers\Reception\ReservationController::class, 'show'])->name('reservations.show');
    Route::get('/reservations/{id}/edit', [\App\Http\Controllers\Reception\ReservationController::class, 'edit'])->name('reservations.edit');
    Route::put('/reservations/{id}', [\App\Http\Controllers\Reception\ReservationController::class, 'update'])->name('reservations.update');
    Route::get('/reservations/{id}/assign-room', [\App\Http\Controllers\Reception\ReservationController::class, 'assignRoomForm'])->name('reservations.assign-room');
    Route::post('/reservations/{id}/assign-room', [\App\Http\Controllers\Reception\ReservationController::class, 'assignRoom'])->name('reservations.assign-room.store');
    
    Route::middleware(['role:receptionist'])->group(function () {
        Route::post('/reservations/{id}/validate', [\App\Http\Controllers\Reception\ReservationController::class, 'validateReservation'])->name('reservations.validate');
        Route::post('/reservations/{id}/reject', [\App\Http\Controllers\Reception\ReservationController::class, 'reject'])->name('reservations.reject');
        Route::post('/reservations/{id}/check-in', [\App\Http\Controllers\Reception\ReservationController::class, 'checkIn'])->name('reservations.check-in');
        Route::post('/reservations/{id}/check-out', [\App\Http\Controllers\Reception\ReservationController::class, 'checkOut'])->name('reservations.check-out');
        Route::get('/rooms', [\App\Http\Controllers\Reception\RoomController::class, 'index'])->name('rooms.index');
    });
    
    Route::get('/police-sheet/{id}/preview', [\App\Http\Controllers\Reception\PoliceSheetController::class, 'preview'])->name('police-sheet.preview');
    Route::get('/police-sheet/{id}/generate', [\App\Http\Controllers\Reception\PoliceSheetController::class, 'generate'])->name('police-sheet.generate');
    Route::post('/police-sheet/batch', [\App\Http\Controllers\Reception\PoliceSheetController::class, 'generateBatch'])->name('police-sheet.batch');
    Route::get('/rooms/refresh', [\App\Http\Controllers\Reception\RoomController::class, 'refresh'])->name('rooms.refresh');
    Route::get('/rooms/{room}/history', [\App\Http\Controllers\Reception\RoomController::class, 'history'])->name('rooms.history');
    Route::get('/guests/staying', [\App\Http\Controllers\Reception\GuestController::class, 'staying'])->name('guests.staying');
    Route::get('/client-linen/create', [\App\Http\Controllers\Reception\ClientLinenController::class, 'create'])->name('client-linen.create');
    Route::get('/client-linen', [\App\Http\Controllers\Reception\ClientLinenController::class, 'index'])->name('client-linen.index');
    Route::post('/client-linen', [\App\Http\Controllers\Reception\ClientLinenController::class, 'store'])->name('client-linen.store');
    Route::post('/client-linen/{clientLinen}/mark-picked-up', [\App\Http\Controllers\Reception\ClientLinenController::class, 'markPickedUp'])->name('client-linen.mark-picked-up');
    Route::post('/relogements', [\App\Http\Controllers\Reception\RelogementController::class, 'store'])->name('relogements.store');
    
    Route::get('/areas', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'index'])->name('areas.index');
    Route::get('/areas/{category}', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'category'])->name('areas.category');
    Route::get('/areas/{category}/create', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'create'])->name('areas.create');
    Route::post('/areas/{category}', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'store'])->name('areas.store');
    Route::post('/area/{area}/state', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'updateState'])->name('areas.update-state');
    Route::delete('/area/{area}', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'destroy'])->name('areas.destroy');
});

if (app()->environment('local')) {
    Route::get('/test-laravel', function() {
        return "LARAVEL RÉPOND : LA ROUTE EST BIEN CHARGÉE !";
    });
}

// Nouvelle route de secours accessible avec simple auth (sans role/hotel.access)
Route::get('/housekeeping/rooms-v2', [\App\Modules\Housekeeping\Controllers\RoomController::class, 'index'])->name('housekeeping.rooms.v2')->middleware('auth');

// Fix 404 Housekeeping: On pointe vers le contrôleur et on autorise l'Admin Hôtel
Route::middleware(['auth', 'role:housekeeping|hotel-admin|super-admin', 'hotel.access'])->prefix('housekeeping')->name('housekeeping.')->group(function () {
    Route::get('/', [\App\Modules\Housekeeping\Controllers\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/refresh', [\App\Modules\Housekeeping\Controllers\DashboardController::class, 'refresh'])->name('dashboard.refresh');
    Route::get('/rooms', [\App\Modules\Housekeeping\Controllers\RoomController::class, 'index'])->name('rooms.index');
    Route::get('/chambres', function() {
        return redirect()->route('housekeeping.rooms.index');
    })->name('chambres.index');
    Route::get('/rooms/refresh', [\App\Modules\Housekeeping\Controllers\RoomController::class, 'refresh'])->name('rooms.refresh');
    Route::get('/rooms/{room}/checklist', [\App\Modules\Housekeeping\Controllers\RoomController::class, 'checklist'])->name('rooms.checklist');
    Route::post('/rooms/{room}/checklist', [\App\Modules\Housekeeping\Controllers\RoomController::class, 'updateChecklist'])->name('rooms.update-checklist');
    Route::post('/rooms/{room}/start-cleaning', [\App\Modules\Housekeeping\Controllers\RoomController::class, 'startCleaning'])->name('rooms.start-cleaning');
    Route::post('/rooms/{room}/take-over', [\App\Modules\Housekeeping\Controllers\RoomController::class, 'takeOver'])->name('rooms.take-over');
    Route::post('/rooms/{room}/complete-cleaning', [\App\Modules\Housekeeping\Controllers\RoomController::class, 'completeCleaning'])->name('rooms.complete-cleaning');
    Route::post('/rooms/{room}/mark-available', [\App\Modules\Housekeeping\Controllers\RoomController::class, 'markAvailable'])->name('rooms.mark-available');
    Route::post('/rooms/{room}/report-maintenance', [\App\Modules\Housekeeping\Controllers\RoomController::class, 'reportMaintenance'])->name('rooms.report-maintenance');
    Route::get('/daily-cleaning', [\App\Modules\Housekeeping\Controllers\RoomController::class, 'dailyCleaning'])->name('daily-cleaning.index');
    Route::post('/rooms/{room}/start-in-stay-cleaning', [\App\Modules\Housekeeping\Controllers\RoomController::class, 'startInStayCleaning'])->name('rooms.start-in-stay-cleaning');
    Route::post('/rooms/{room}/complete-in-stay-cleaning', [\App\Modules\Housekeeping\Controllers\RoomController::class, 'completeInStayCleaning'])->name('rooms.complete-in-stay-cleaning');
    Route::get('/history', [\App\Modules\Housekeeping\Controllers\HistoryController::class, 'index'])->name('history.index');
    Route::get('/client-linen', [\App\Modules\Housekeeping\Controllers\ClientLinenController::class, 'index'])->name('client-linen.index');
    Route::get('/client-linen/create', [\App\Modules\Housekeeping\Controllers\ClientLinenController::class, 'create'])->name('client-linen.create');
    Route::post('/client-linen', [\App\Modules\Housekeeping\Controllers\ClientLinenController::class, 'store'])->name('client-linen.store');
    Route::get('/lost-found', [\App\Http\Controllers\Reception\LostFoundController::class, 'myItems'])->name('lost-found.index');
    
    Route::get('/areas', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'index'])->name('areas.index');
    Route::get('/areas/{category}', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'category'])->name('areas.category');
    Route::get('/areas/{category}/create', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'create'])->name('areas.create');
    Route::post('/areas/{category}', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'store'])->name('areas.store');
    Route::post('/area/{area}/state', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'updateState'])->name('areas.update-state');
    Route::delete('/area/{area}', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'destroy'])->name('areas.destroy');
});

Route::middleware(['auth', 'role:maintenance|hotel-admin|receptionist|housekeeping', 'hotel.access'])->prefix('maintenance')->name('maintenance.')->group(function () {
    Route::get('/', [\App\Modules\Maintenance\Controllers\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/refresh', [\App\Modules\Maintenance\Controllers\DashboardController::class, 'refresh'])->name('dashboard.refresh');
    Route::get('/rooms', [\App\Modules\Maintenance\Controllers\RoomController::class, 'index'])->name('rooms.index');
    Route::get('/rooms/refresh', [\App\Modules\Maintenance\Controllers\RoomController::class, 'refresh'])->name('rooms.refresh');
    Route::get('/rooms/{room}', [\App\Modules\Maintenance\Controllers\RoomController::class, 'show'])->name('rooms.show');
    Route::post('/rooms/{room}/technical-state', [\App\Modules\Maintenance\Controllers\RoomController::class, 'updateTechnicalState'])->name('rooms.update-technical-state');
    Route::get('/history', [\App\Modules\Maintenance\Controllers\HistoryController::class, 'index'])->name('history.index');
    Route::get('/stats', [\App\Modules\Maintenance\Controllers\StatsController::class, 'index'])->name('stats.index');
    Route::get('/stats/export', [\App\Modules\Maintenance\Controllers\StatsController::class, 'exportCsv'])->name('stats.export');
    Route::get('/pannes', [\App\Modules\Maintenance\Controllers\PanneController::class, 'index'])->name('pannes.index');
    Route::get('/pannes/create', [\App\Modules\Maintenance\Controllers\PanneController::class, 'create'])->name('pannes.create');
    Route::get('/pannes/select-room', [\App\Modules\Maintenance\Controllers\PanneController::class, 'selectRoom'])->name('pannes.select-room');
    Route::get('/pannes/select-area', [\App\Modules\Maintenance\Controllers\PanneController::class, 'selectArea'])->name('pannes.select-area');
    Route::post('/pannes', [\App\Modules\Maintenance\Controllers\PanneController::class, 'store'])->name('pannes.store');
    Route::get('/pannes/{panne}', [\App\Modules\Maintenance\Controllers\PanneController::class, 'show'])->name('pannes.show');
    Route::post('/pannes/{panne}/start', [\App\Modules\Maintenance\Controllers\PanneController::class, 'startMaintenance'])->name('pannes.start');
    Route::post('/pannes/{panne}/resolve', [\App\Modules\Maintenance\Controllers\PanneController::class, 'resolve'])->name('pannes.resolve');
    Route::post('/pannes/{panne}/note', [\App\Modules\Maintenance\Controllers\PanneController::class, 'addNote'])->name('pannes.note');
    Route::get('/panne-types', [\App\Modules\Maintenance\Controllers\PanneTypeCategoryController::class, 'index'])->name('panne-types.index');
    Route::post('/panne-categories', [\App\Modules\Maintenance\Controllers\PanneTypeCategoryController::class, 'storeCategory'])->name('panne-categories.store');
    Route::put('/panne-categories/{panneCategory}', [\App\Modules\Maintenance\Controllers\PanneTypeCategoryController::class, 'updateCategory'])->name('panne-categories.update');
    Route::delete('/panne-categories/{panneCategory}', [\App\Modules\Maintenance\Controllers\PanneTypeCategoryController::class, 'destroyCategory'])->name('panne-categories.destroy');
    Route::post('/panne-types', [\App\Modules\Maintenance\Controllers\PanneTypeCategoryController::class, 'storeType'])->name('panne-types.store');
    Route::put('/panne-types/{panneType}', [\App\Modules\Maintenance\Controllers\PanneTypeCategoryController::class, 'updateType'])->name('panne-types.update');
    Route::delete('/panne-types/{panneType}', [\App\Modules\Maintenance\Controllers\PanneTypeCategoryController::class, 'destroyType'])->name('panne-types.destroy');
    
    Route::get('/areas', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'index'])->name('areas.index');
    Route::get('/areas/{category}', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'category'])->name('areas.category');
    Route::get('/areas/{category}/create', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'create'])->name('areas.create');
    Route::post('/areas/{category}', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'store'])->name('areas.store');
    Route::post('/area/{area}/state', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'updateState'])->name('areas.update-state');
    Route::delete('/area/{area}', [\App\Modules\Maintenance\Controllers\MaintenanceAreaController::class, 'destroy'])->name('areas.destroy');
});

// Routes Lost & Found pour la réception
Route::middleware(['auth', 'reception.or.admin', 'hotel.access'])->prefix('reception/lost-found')->name('reception.lost-found.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Reception\LostFoundController::class, 'index'])->name('index');
    Route::get('/create', [\App\Http\Controllers\Reception\LostFoundController::class, 'create'])->name('create');
    Route::post('/', [\App\Http\Controllers\Reception\LostFoundController::class, 'store'])->name('store');
    Route::get('/{foundItem}', [\App\Http\Controllers\Reception\LostFoundController::class, 'show'])->name('show');
    Route::post('/{foundItem}/claim', [\App\Http\Controllers\Reception\LostFoundController::class, 'claim'])->name('claim');
});

Route::middleware(['auth', 'role:laundry|hotel-admin', 'hotel.access'])->prefix('laundry')->name('laundry.')->group(function () {
    Route::get('/', [\App\Modules\Laundry\Controllers\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/refresh', [\App\Modules\Laundry\Controllers\DashboardController::class, 'refresh'])->name('dashboard.refresh');
    Route::get('/collections', [\App\Modules\Laundry\Controllers\CollectionController::class, 'index'])->name('collections.index');
    Route::get('/collections/{collection}', [\App\Modules\Laundry\Controllers\CollectionController::class, 'show'])->name('collections.show');
    Route::put('/collections/{collection}', [\App\Modules\Laundry\Controllers\CollectionController::class, 'update'])->name('collections.update');
    Route::post('/collections/{collection}/status', [\App\Modules\Laundry\Controllers\CollectionController::class, 'updateStatus'])->name('collections.update-status');
    Route::get('/item-types', [\App\Modules\Laundry\Controllers\ItemTypeController::class, 'index'])->name('item-types.index');
    Route::post('/item-types', [\App\Modules\Laundry\Controllers\ItemTypeController::class, 'store'])->name('item-types.store');
    Route::put('/item-types/{itemType}', [\App\Modules\Laundry\Controllers\ItemTypeController::class, 'update'])->name('item-types.update');
    Route::delete('/item-types/{itemType}', [\App\Modules\Laundry\Controllers\ItemTypeController::class, 'destroy'])->name('item-types.destroy');
    Route::get('/history', [\App\Modules\Laundry\Controllers\HistoryController::class, 'index'])->name('history.index');
    Route::get('/client-linen', [\App\Modules\Laundry\Controllers\ClientLinenController::class, 'index'])->name('client-linen.index');
    Route::post('/client-linen/{clientLinen}/status', [\App\Modules\Laundry\Controllers\ClientLinenController::class, 'updateStatus'])->name('client-linen.update-status');
    Route::get('/lost-found', [\App\Http\Controllers\Reception\LostFoundController::class, 'myItems'])->name('lost-found.index');
});

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/f/{hotel}', [PublicFormController::class, 'show'])->name('public.form');
});
Route::middleware('throttle:20,60')->group(function () {
    Route::post('/f/{hotel}', [PublicFormController::class, 'store'])->name('public.form.store');
});

Route::middleware('throttle:120,1')->prefix('api/hotels/{hotel}')->name('api.')->group(function () {
    Route::get('/room-types', [\App\Http\Controllers\Api\RoomAvailabilityController::class, 'getRoomTypes'])->name('room-types');
    Route::get('/available-rooms', [\App\Http\Controllers\Api\RoomAvailabilityController::class, 'getAvailableRooms'])->name('available-rooms');
    Route::get('/rooms/{room}/availability', [\App\Http\Controllers\Api\RoomAvailabilityController::class, 'checkRoomAvailability'])->name('room-availability');
    Route::get('/clients/search', [\App\Http\Controllers\ClientController::class, 'search'])->name('clients.search');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/sessions', [\App\Http\Controllers\UserSessionController::class, 'index'])->name('sessions.index');
    Route::delete('/sessions/{sessionId}', [\App\Http\Controllers\UserSessionController::class, 'destroy'])->name('sessions.destroy');
    Route::post('/sessions/{sessionId}/trust', [\App\Http\Controllers\UserSessionController::class, 'trust'])->name('sessions.trust');
    Route::post('/sessions/destroy-others', [\App\Http\Controllers\UserSessionController::class, 'destroyOthers'])->name('sessions.destroy-others');
    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/mark-all-read', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
    Route::get('/notifications/load-more', [\App\Http\Controllers\NotificationController::class, 'loadMore'])->name('notifications.load-more');
    Route::prefix('api/notifications')->name('api.notifications.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\NotificationController::class, 'index'])->name('index');
        Route::get('/unread-count', [\App\Http\Controllers\Api\NotificationController::class, 'unreadCount'])->name('unread-count');
        Route::get('/pending-operations', [\App\Http\Controllers\Api\NotificationController::class, 'checkPendingOperations'])->name('pending-operations');
        Route::post('/{notification}/read', [\App\Http\Controllers\Api\NotificationController::class, 'markSingleAsRead'])->name('read');
        Route::post('/read-all', [\App\Http\Controllers\Api\NotificationController::class, 'markAllAsRead'])->name('read-all');
        Route::delete('/{notification}', [\App\Http\Controllers\Api\NotificationController::class, 'destroy'])->name('destroy');
    });
});

require __DIR__.'/auth.php';
