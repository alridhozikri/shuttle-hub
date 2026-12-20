<?php

use App\Http\Controllers\Admin\AdminBookingController;
use App\Http\Controllers\Admin\AdminMasterController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

Route::get('/config', [PublicController::class, 'config']);
Route::get('/courts', [PublicController::class, 'courts']);
Route::get('/courts/availability', [PublicController::class, 'availability']);
Route::post('/admin/login', [AuthController::class, 'adminLogin'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::patch('/me', [AuthController::class, 'update']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/bookings', [BookingController::class, 'index']);
    Route::post('/bookings', [BookingController::class, 'store'])->middleware('throttle:20,1');
    Route::get('/bookings/{booking}', [BookingController::class, 'show']);
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->middleware('throttle:15,1');
    Route::post('/bookings/{booking}/payment', [BookingController::class, 'pay'])->middleware('throttle:10,1');
    Route::get('/bookings/{booking}/proof', [BookingController::class, 'proof']);

    Route::prefix('admin')->middleware('admin')->group(function () {
        Route::get('/bookings', [AdminBookingController::class, 'index']);
        Route::post('/bookings', [AdminBookingController::class, 'store']);
        Route::get('/bookings/validate/{code}', [AdminBookingController::class, 'validateCode'])->middleware('throttle:60,1');
        Route::post('/bookings/{booking}/cancel', [AdminBookingController::class, 'cancel']);
        Route::patch('/bookings/{booking}/refund', [AdminBookingController::class, 'markRefunded']);

        Route::get('/payments', [AdminBookingController::class, 'payments']);
        Route::get('/payments/{payment}/proof', [AdminBookingController::class, 'proof']);
        Route::patch('/payments/{payment}/verify', [AdminBookingController::class, 'verify']);
        Route::patch('/payments/{payment}/reject', [AdminBookingController::class, 'reject']);

        Route::get('/courts', [AdminMasterController::class, 'courts']);
        Route::post('/courts', [AdminMasterController::class, 'courtStore']);
        Route::patch('/courts/{court}', [AdminMasterController::class, 'courtUpdate']);
        Route::delete('/courts/{court}', [AdminMasterController::class, 'courtDestroy']);

        Route::get('/pricing-rules', [AdminMasterController::class, 'pricing']);
        Route::patch('/pricing-rules/{rule}', [AdminMasterController::class, 'pricingUpdate']);

        Route::get('/holidays', [AdminMasterController::class, 'holidays']);
        Route::post('/holidays', [AdminMasterController::class, 'holidayStore']);
        Route::delete('/holidays/{holiday}', [AdminMasterController::class, 'holidayDestroy']);

        Route::get('/blocked-slots', [AdminMasterController::class, 'blocks']);
        Route::post('/blocked-slots', [AdminMasterController::class, 'blockStore']);
        Route::delete('/blocked-slots/{block}', [AdminMasterController::class, 'blockDestroy']);

        Route::get('/reports', [AdminReportController::class, 'index']);
    });
});
