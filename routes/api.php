<?php

use App\Http\Controllers\Api\AssistanceRequestController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DonorApplicationController;
use App\Http\Controllers\Api\IdentityDocumentController;
use App\Http\Controllers\Api\PaymentDestinationController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ChatMessageController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\XenditWebhookController;
use App\Http\Controllers\Api\DonationController;
use Illuminate\Support\Facades\Route;

Route::get('health', fn () => ['application' => 'Nasi Darurat', 'status' => 'ok']);

// Publik: dibatasi agar tidak bisa di-brute-force
Route::middleware('throttle:10,1')->group(function () {
    Route::post('auth/forgot-password', [\App\Http\Controllers\Web\MobilePasswordController::class, 'send'])->middleware('throttle:4,1');
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('auth/register', [AuthController::class, 'register']);
    Route::post('auth/login', [AuthController::class, 'login']);
    Route::post('auth/google', [AuthController::class, 'google']);
    Route::post('auth/google/reset-password', [\App\Http\Controllers\Web\MobilePasswordController::class, 'resetWithGoogle'])
        ->middleware('throttle:4,1,google-reset:');
});

// Dipanggil Xendit, tanpa auth:sanctum (diverifikasi lewat callback token di controller)
Route::post('webhook/xendit', [XenditWebhookController::class, 'handle']);
Route::post('webhooks/xendit', [XenditWebhookController::class, 'handle']);

Route::middleware(['auth:sanctum', 'active', 'mobile.account'])->group(function () {
    Route::prefix('operator/donor-applications')->controller(\App\Http\Controllers\Api\OperatorDonorController::class)->group(function () {
        Route::get('', 'index');
        Route::get('{application}', 'show')->whereNumber('application');
        Route::get('{application}/identity', 'identity')->whereNumber('application')->middleware('throttle:20,1');
        Route::post('{application}/review', 'review')->whereNumber('application')->middleware('throttle:10,1');
    });
    Route::prefix('operator')->controller(\App\Http\Controllers\Api\OperatorDistributionController::class)->group(function () {
        Route::get('distributions', 'index');
        Route::post('distributions', 'create')->middleware('throttle:10,1');
        Route::post('distributions/{distribution}/disburse', 'disburse')->middleware('throttle:6,1');
        Route::post('distributions/{distribution}/complete', 'complete')->middleware('throttle:6,1');
        Route::post('distributions/{distribution}/shipping/quote', 'quote')->middleware('throttle:6,1,operator-quote:');
        Route::post('distributions/{distribution}/shipping/book', 'book')->middleware('throttle:4,1,operator-book:');
        Route::get('distributions/{distribution}/shipping/track', 'track')->middleware('throttle:12,1');
    });
    Route::post('firebase/session', [\App\Http\Controllers\Api\FirebaseController::class, 'session'])->middleware('throttle:30,1');
    Route::post('firebase/device', [\App\Http\Controllers\Api\FirebaseController::class, 'device'])->middleware('throttle:30,1');
    Route::get('assistance-policy', function () {
        $policy = \App\Models\AssistancePolicy::find(1);
        return ['data' => [
            'monthly_request_limit' => \App\Models\AssistancePolicy::monthlyLimitFor('money', $policy),
            'max_request_cost' => $policy?->max_request_cost ?? 30000,
            'staples_monthly_limit' => \App\Models\AssistancePolicy::monthlyLimitFor('staples', $policy),
            'staples_max_cost' => \App\Models\AssistancePolicy::maxCostFor('staples', $policy),
        ]];
    });
    Route::get('notifications', [\App\Http\Controllers\Api\SupportChatController::class, 'notifications']);
    Route::get('support-chat/{channel}', [\App\Http\Controllers\Api\SupportChatController::class, 'index']);
    Route::post('support-chat/{channel}', [\App\Http\Controllers\Api\SupportChatController::class, 'store'])->middleware('throttle:30,1');
    Route::post('support-chat/{channel}/read', [\App\Http\Controllers\Api\SupportChatController::class, 'markRead']);
    Route::get('support-inbox', [\App\Http\Controllers\Api\SupportChatController::class, 'threads']);
    Route::get('support-inbox/{owner}/{channel}', [\App\Http\Controllers\Api\SupportChatController::class, 'staffIndex'])->whereNumber('owner');
    Route::post('support-inbox/{owner}/{channel}', [\App\Http\Controllers\Api\SupportChatController::class, 'staffStore'])->whereNumber('owner')->middleware('throttle:30,1');
    Route::post('support-inbox/{owner}/{channel}/read', [\App\Http\Controllers\Api\SupportChatController::class, 'staffRead'])->whereNumber('owner');
    Route::post('auth/change-password', [AuthController::class, 'changePassword'])->middleware('throttle:6,1');
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::post('role', [RoleController::class, 'update'])->middleware('throttle:10,1');

    Route::get('donations', [DonationController::class, 'index']);
    Route::get('donations/summary', [DonationController::class, 'summary']);
    Route::get('published-reports', \App\Http\Controllers\Api\PublishedReportController::class);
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
    });

    // Permintaan bantuan
    Route::controller(\App\Http\Controllers\Api\RecipientDeliveryController::class)
        ->prefix('assistance-requests/{assistance}')->group(function () {
            Route::get('tracking', 'tracking')->middleware('throttle:12,1');
            Route::get('receipt', 'receipt');
            Route::post('receipt', 'upload')->middleware('throttle:6,1');
        });
    Route::get('assistance-requests', [AssistanceRequestController::class, 'index']);
    Route::post('assistance-requests', [AssistanceRequestController::class, 'store'])->middleware('throttle:10,1');
    Route::get('assistance-requests/{assistanceRequest}', [AssistanceRequestController::class, 'show']);
    Route::post('assistance-requests/{assistanceRequest}/cancel', [AssistanceRequestController::class, 'cancel'])->middleware('throttle:10,1');

     // Chat per pengajuan
    Route::get('assistance-requests/{assistanceRequest}/messages', [ChatMessageController::class, 'index']);
    Route::post('assistance-requests/{assistanceRequest}/messages', [ChatMessageController::class, 'store'])->middleware('throttle:30,1');

});
