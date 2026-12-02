<?php

use App\Http\Controllers\Api\ExternalApiController;
use App\Http\Controllers\Web\AdminController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\ShipmentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| CargoTrace Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/health', fn () => response()->json(['status' => 'ok']))->name('health');

Route::get('/', fn () => auth()->check()
    ? redirect()->route('dashboard')
    : redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Shipments (Customer sees own; Admin/Operator manage all)
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('/shipments/create', [ShipmentController::class, 'create'])
        ->middleware('role:admin,operator')
        ->name('shipments.create');
    Route::post('/shipments', [ShipmentController::class, 'store'])
        ->middleware('role:admin,operator')
        ->name('shipments.store');
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])->name('shipments.show');
    Route::get('/shipments/{shipment}/edit', [ShipmentController::class, 'edit'])
        ->middleware('role:admin,operator')
        ->name('shipments.edit');
    Route::put('/shipments/{shipment}', [ShipmentController::class, 'update'])
        ->middleware('role:admin,operator')
        ->name('shipments.update');
    Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy'])
        ->middleware('role:admin,operator')
        ->name('shipments.destroy');

    // Tracking & Exceptions
    Route::post('/shipments/{shipment}/tracking', [ShipmentController::class, 'addTracking'])
        ->middleware('role:admin,operator')
        ->name('shipments.tracking.store');
    Route::post('/shipments/{shipment}/exceptions', [ShipmentController::class, 'storeException'])
        ->middleware('role:admin,operator')
        ->name('shipments.exceptions.store');
    Route::patch('/exceptions/{exception}', [ShipmentController::class, 'updateException'])
        ->middleware('role:admin,operator')
        ->name('exceptions.update');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');

    // Session-authenticated JSON endpoints for UI Fetch API widgets (Live Map + Weather + Geocoding)
    Route::get('/web-api/dashboard/metrics', [DashboardController::class, 'liveMetrics'])->name('web-api.dashboard.metrics');
    Route::get('/web-api/shipments/{shipment}/live', [ShipmentController::class, 'liveTracking'])->name('web-api.shipments.live');
    Route::get('/web-api/external/geocode', [ExternalApiController::class, 'geocode'])->name('web-api.geocode');
    Route::get('/web-api/external/weather', [ExternalApiController::class, 'weather'])->name('web-api.weather');

    // Staff Operational Master Data (Carriers, Locations, Exceptions, Reports)
    Route::middleware('role:admin,operator')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export-csv', [ReportController::class, 'exportCsv'])->name('reports.exportCsv');
        Route::get('/exceptions', [AdminController::class, 'exceptions'])->name('exceptions.index');
        Route::get('/carriers', [AdminController::class, 'carriers'])->name('carriers.index');
        Route::post('/carriers', [AdminController::class, 'storeCarrier'])->name('carriers.store');
        Route::put('/carriers/{carrier}', [AdminController::class, 'updateCarrier'])->name('carriers.update');
        Route::delete('/carriers/{carrier}', [AdminController::class, 'destroyCarrier'])->name('carriers.destroy');
        Route::get('/locations', [AdminController::class, 'locations'])->name('locations.index');
        Route::post('/locations', [AdminController::class, 'storeLocation'])->name('locations.store');
        Route::put('/locations/{location}', [AdminController::class, 'updateLocation'])->name('locations.update');
        Route::delete('/locations/{location}', [AdminController::class, 'destroyLocation'])->name('locations.destroy');
    });

    // Administrator Only: Users, Audit Logs, Threshold Settings
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [AdminController::class, 'users'])->name('users');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::patch('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::get('/audit-logs', [AdminController::class, 'auditLogs'])->name('audit-logs');
        Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
        Route::post('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');
    });
});
