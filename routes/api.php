<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EquipmentController;
use App\Http\Controllers\Api\EquipmentReportController;
use App\Http\Controllers\Api\FuelLogController;
use App\Http\Controllers\Api\MaintenanceController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/equipments/preventive-alerts', [EquipmentReportController::class, 'preventiveAlerts']);
    Route::apiResource('equipments', EquipmentController::class);
    Route::post('/equipments/{equipment}/fuel-logs', [FuelLogController::class, 'store']);
    Route::post('/equipments/{equipment}/maintenances', [MaintenanceController::class, 'store']);
    Route::get('/equipments/{equipment}/report', [EquipmentReportController::class, 'report']);
});
