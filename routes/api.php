<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DonationController;
use App\Http\Controllers\Api\DonorApplicationController;
use App\Http\Controllers\Api\XenditWebhookController;
use App\Http\Controllers\Api\AssistanceRequestController;
use App\Http\Controllers\Api\AssistanceReviewController;
use Illuminate\Support\Facades\Route;

Route::post('auth/register', [AuthController::class, 'register']);
Route::post('auth/login', [AuthController::class, 'login']);

// dipanggil Xendit, tanpa auth:sanctum (diverifikasi lewat callback token)
Route::post('webhooks/xendit', [XenditWebhookController::class, 'handle']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);

    Route::post('donor-applications', [DonorApplicationController::class, 'store']);
    Route::post('donor-applications/{application}/review', [DonorApplicationController::class, 'review']);

Route::get('assistance-requests', [AssistanceRequestController::class, 'index']);
Route::post('assistance-requests', [AssistanceRequestController::class, 'store']);
Route::get('assistance-requests/{assistanceRequest}', [AssistanceRequestController::class, 'show']);
Route::post('assistance-requests/{assistanceRequest}/cancel', [AssistanceRequestController::class, 'cancel']);

Route::get('assistance-requests/{assistanceRequest}/reviews', [AssistanceReviewController::class, 'index']);
Route::post('assistance-requests/{assistanceRequest}/reviews', [AssistanceReviewController::class, 'store']);
});