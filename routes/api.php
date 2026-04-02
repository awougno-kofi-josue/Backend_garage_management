<?php

use App\Http\Controllers\Api\V1\AppointmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClientController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\InterventionController;
use App\Http\Controllers\Api\V1\PromotionController;
use App\Http\Controllers\Api\V1\ReceiptController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\VehicleController;
use App\Http\Controllers\Api\V1\WorkOrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('auth/login', [AuthController::class, 'login']);
    Route::get('public/promotions', [PromotionController::class, 'publicIndex']);

    Route::middleware(['auth:api', 'active'])->group(function (): void {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/refresh', [AuthController::class, 'refresh']);
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::post('auth/change-password', [AuthController::class, 'changePassword']);

        Route::get('dashboard/me', [DashboardController::class, 'me']);

        Route::apiResource('clients', ClientController::class);
        Route::apiResource('vehicles', VehicleController::class);
        Route::apiResource('appointments', AppointmentController::class);
        Route::patch('appointments/{appointment}/status', [AppointmentController::class, 'updateStatus']);
        Route::post('appointments/{appointment}/assign', [AppointmentController::class, 'assignMechanic']);
        Route::post('appointments/{appointment}/convert-to-work-order', [AppointmentController::class, 'convertToWorkOrder']);

        Route::apiResource('work-orders', WorkOrderController::class)->parameters(['work-orders' => 'workOrder']);
        Route::patch('work-orders/{workOrder}/status', [WorkOrderController::class, 'updateStatus']);
        Route::post('work-orders/{workOrder}/assign', [WorkOrderController::class, 'assignMechanic']);
        Route::post('work-orders/{workOrder}/receipt', [WorkOrderController::class, 'generateReceipt']);

        Route::apiResource('interventions', InterventionController::class);
        Route::apiResource('receipts', ReceiptController::class)->only(['index', 'show']);
        Route::patch('receipts/{receipt}/pay', [ReceiptController::class, 'markPaid']);

        Route::apiResource('promotions', PromotionController::class);

        Route::middleware('role:director')->group(function (): void {
            Route::apiResource('users', UserController::class);
            Route::patch('users/{user}/status', [UserController::class, 'updateStatus']);
        });
    });
});
