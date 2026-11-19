<?php

use App\Http\Controllers\Api\AssistanceRequestController;
use App\Http\Controllers\Api\AssistanceReviewController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DonorApplicationController;
use App\Http\Controllers\Api\IdentityDocumentController;
use App\Http\Controllers\Api\PaymentDestinationController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ChatMessageController;
use App\Http\Controllers\Api\XenditWebhookController;
use App\Http\Controllers\Api\DonationController;
use Illuminate\Support\Facades\Route;

Route::get('health', fn () => ['application' => 'Nasi Darurat', 'status' => 'ok']);

// Publik: dibatasi agar tidak bisa di-brute-force
Route::middleware('throttle:10,1')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('auth/register', [AuthController::class, 'register']);
    Route::post('auth/login', [AuthController::class, 'login']);
});

// Dipanggil Xendit, tanpa auth:sanctum (diverifikasi lewat callback token di controller)
Route::post('webhook/xendit', [XenditWebhookController::class, 'handle']);
Route::post('webhooks/xendit', [XenditWebhookController::class, 'handle']);

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::post('firebase/session', [\App\Http\Controllers\Api\FirebaseController::class, 'session'])->middleware('throttle:30,1');
    Route::post('firebase/device', [\App\Http\Controllers\Api\FirebaseController::class, 'device'])->middleware('throttle:30,1');
    Route::get('assistance-policy', fn () => ['data' => \App\Models\AssistancePolicy::findOrFail(1)->only(['monthly_request_limit', 'max_request_cost'])]);
    Route::get('notifications', [\App\Http\Controllers\Api\SupportChatController::class, 'notifications']);
    Route::get('support-chat/{channel}', [\App\Http\Controllers\Api\SupportChatController::class, 'index']);
    Route::post('support-chat/{channel}', [\App\Http\Controllers\Api\SupportChatController::class, 'store'])->middleware('throttle:30,1');
    Route::post('support-chat/{channel}/read', [\App\Http\Controllers\Api\SupportChatController::class, 'markRead']);
    Route::get('support-inbox', [\App\Http\Controllers\Api\SupportChatController::class, 'threads']);
    Route::get('support-inbox/{owner}/{channel}', [\App\Http\Controllers\Api\SupportChatController::class, 'staffIndex'])->whereNumber('owner');
    Route::post('support-inbox/{owner}/{channel}', [\App\Http\Controllers\Api\SupportChatController::class, 'staffStore'])->whereNumber('owner')->middleware('throttle:30,1');
    Route::post('support-inbox/{owner}/{channel}/read', [\App\Http\Controllers\Api\SupportChatController::class, 'staffRead'])->whereNumber('owner');
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);

    Route::post('operator/donor-applications/{application}/review', [DonorApplicationController::class, 'review'])->whereNumber('application')->middleware('throttle:6,1');
    Route::get('donations', [DonationController::class, 'index']);
    Route::get('donations/summary', [DonationController::class, 'summary']);
    Route::post('donations/money', [DonationController::class, 'storeMoney']);
    Route::post('donations/goods', [DonationController::class, 'storeGoods']);
    Route::get('donations/{donation}', [DonationController::class, 'show'])->whereNumber('donation');

    // Profil
    Route::get('profile', [ProfileController::class, 'show']);
    Route::post('profile', [ProfileController::class, 'update']); // POST karena ada upload avatar

    // KTP milik sendiri (upload multipart, berkas disimpan privat)
    Route::get('identity-document', [IdentityDocumentController::class, 'show']);
    Route::post('identity-document', [IdentityDocumentController::class, 'store'])->middleware('throttle:6,1');

    // Tujuan pembayaran (rekening/QRIS/e-wallet) untuk donatur
    Route::get('payment-destinations', [PaymentDestinationController::class, 'index']);
    Route::get('payment-destinations/{id}', [PaymentDestinationController::class, 'show'])->whereNumber('id');

    // Pendaftaran donatur
    Route::get('donor-applications', [DonorApplicationController::class, 'index']);
    Route::get('donor-applications/{id}', [DonorApplicationController::class, 'show'])->whereNumber('id');
    Route::middleware('throttle:6,1')->group(function () {
        Route::post('donor-applications', [DonorApplicationController::class, 'store']);
        Route::post('donor-applications/{application}/review', [DonorApplicationController::class, 'review'])
            ->whereNumber('application');
    });

    // Permintaan bantuan
    Route::get('assistance-requests', [AssistanceRequestController::class, 'index']);
    Route::post('assistance-requests', [AssistanceRequestController::class, 'store'])->middleware('throttle:10,1');
    Route::get('assistance-requests/{assistanceRequest}', [AssistanceRequestController::class, 'show']);
    Route::post('assistance-requests/{assistanceRequest}/cancel', [AssistanceRequestController::class, 'cancel'])->middleware('throttle:10,1');

    Route::get('assistance-requests/{assistanceRequest}/reviews', [AssistanceReviewController::class, 'index']);
    Route::post('assistance-requests/{assistanceRequest}/reviews', [AssistanceReviewController::class, 'store'])->middleware('throttle:30,1');

     // Chat per pengajuan
    Route::get('assistance-requests/{assistanceRequest}/messages', [ChatMessageController::class, 'index']);
    Route::post('assistance-requests/{assistanceRequest}/messages', [ChatMessageController::class, 'store'])->middleware('throttle:30,1');

});
