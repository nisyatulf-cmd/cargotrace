<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarrierController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExceptionController;
use App\Http\Controllers\Api\ExternalApiController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\ShipmentController;
use App\Http\Controllers\Api\TrackingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| CargoTrace REST API Routes
|--------------------------------------------------------------------------
*/

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    Route::get('/dashboard/metrics', [DashboardController::class, 'metrics']);
    Route::get('/notifications', [DashboardController::class, 'notifications']);
    Route::patch('/notifications/{notification}/read', [DashboardController::class, 'markNotificationRead']);

    Route::get('/external/geocode', [ExternalApiController::class, 'geocode']);
    Route::get('/external/weather', [ExternalApiController::class, 'weather']);

    // Shipments & Tracking & Exceptions (fine-grained authorization in controllers/policies)
    Route::get('/shipments', [ShipmentController::class, 'index']);
    Route::post('/shipments', [ShipmentController::class, 'store'])->middleware('role:admin,operator');
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show']);
    Route::match(['put', 'patch'], '/shipments/{shipment}', [ShipmentController::class, 'update'])->middleware('role:admin,operator');
    Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy'])->middleware('role:admin,operator');

    Route::get('/shipments/{shipment}/tracking', [TrackingController::class, 'index']);
    Route::post('/shipments/{shipment}/tracking', [TrackingController::class, 'store'])->middleware('role:admin,operator');

    Route::get('/shipments/{shipment}/exceptions', [ExceptionController::class, 'index']);
    Route::post('/shipments/{shipment}/exceptions', [ExceptionController::class, 'store'])->middleware('role:admin,operator');
    Route::patch('/exceptions/{exception}', [ExceptionController::class, 'update'])->middleware('role:admin,operator');

    // Carriers & Locations
    Route::get('/carriers', [CarrierController::class, 'index']);
    Route::post('/carriers', [CarrierController::class, 'store'])->middleware('role:admin,operator');

    Route::get('/locations', [LocationController::class, 'index']);
    Route::post('/locations', [LocationController::class, 'store'])->middleware('role:admin,operator');
});
