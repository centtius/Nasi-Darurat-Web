<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DonorApplicationController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => ['application'=>'Nasi Darurat', 'status'=>'ok']);
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/donor-applications', [DonorApplicationController::class, 'store']);
    Route::post('/operator/donor-applications/{application}/review', [DonorApplicationController::class, 'review']);
});
