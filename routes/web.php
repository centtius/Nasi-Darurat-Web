<?php

use App\Filament\Pages\ManageMessages;
use App\Filament\Pages\Settings;
use Illuminate\Http\Request;
use App\Filament\Resources\DonationResource;
use App\Filament\Resources\IdentityDocumentResource;
use App\Filament\Resources\UserResource;
use App\Http\Controllers\Web\AssistancePolicyController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DonationController;
use App\Http\Controllers\Web\IdentityDocumentController;
use App\Http\Controllers\Web\UserController;
use Illuminate\Support\Facades\Route;

Route::get('chat-lampiran/{message}', \App\Http\Controllers\Web\ChatAttachmentController::class)->middleware('signed')->whereNumber('message')->name('chat.attachment');

Route::get('laporan-bukti/{report}/{item}', \App\Http\Controllers\Web\ReportProofController::class)->middleware(['signed', 'throttle:60,1'])->whereNumber('report')->whereNumber('item')->name('report.proof');

Route::get('/unduh/android', function () {
    $apk = config('services.apk.path');
    abort_unless(is_file($apk) && is_readable($apk) && filesize($apk) > 0, 404);

    return response()->download($apk, 'Nasi-Darurat.apk', [
        'Content-Type' => 'application/vnd.android.package-archive',
        'X-Content-Type-Options' => 'nosniff',
        'Cache-Control' => 'no-cache, must-revalidate',
    ]);
})->name('apk.download');

Route::get('/', function () {
    $policy = null;
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('assistance_policy')) {
            $policy = \App\Models\AssistancePolicy::query()->find(1, ['monthly_request_limit', 'max_request_cost']);
        }
    } catch (\Illuminate\Database\QueryException $exception) {
        report($exception);
    }
    $download = config('services.apk.download_url');
    $apk = config('services.apk.path');
    $sizeMb = null;
    if (! $download && is_file($apk) && is_readable($apk) && filesize($apk) > 0) {
        $download = route('apk.download');
        $sizeMb = number_format(filesize($apk) / 1_000_000, 1, ',', '.');
    }

    return view('landing_page', compact('policy', 'download', 'sizeMb'));
})->name('landing');
Route::view('donasi/selesai', 'payment-return');
Route::view('donasi/gagal', 'payment-return');
Route::view('akun/pulihkan', 'mobile-password')->middleware('cache.headers:no_store');
Route::post('akun/pulihkan', [\App\Http\Controllers\Web\MobilePasswordController::class, 'reset'])->middleware('throttle:8,1');

// Alternate login URL uses the same Filament page and session.
Route::prefix('web-admin')->name('web-admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', fn () => redirect('/admin/login'))->name('login');
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
    });
    Route::post('logout', [AuthController::class, 'logout'])->middleware(['auth', 'active', 'staff.role:super_admin'])->name('logout');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::post('login', [AuthController::class, 'login'])
        ->middleware(['guest', 'throttle:5,1'])->name('login.submit');

    Route::middleware(['auth', 'active', 'staff.role:super_admin'])->group(function () {
        Route::get('laporan/bukti-biaya/{item}', function (int $item) { return \App\Http\Controllers\Web\ReportProofController::file(\Illuminate\Support\Facades\DB::table('report_cost_items')->where('id', $item)->value('proof_path')); })->whereNumber('item')->name('report-cost-proof');
        Route::post('notifikasi-kuota/periksa', [\App\Http\Controllers\Web\QuotaNotificationController::class, 'refresh'])->middleware('throttle:20,1')->name('quota-notifications.refresh');
        Route::post('notifikasi-kuota/{notification}/baca', [\App\Http\Controllers\Web\QuotaNotificationController::class, 'read'])->whereNumber('notification')->name('quota-notifications.read');
        Route::get('penyaluran/{distribution}/bukti-penyaluran', \App\Http\Controllers\Web\DistributionProofController::class)->name('distribution-proof');
        Route::controller(\App\Http\Controllers\Web\ReceiptReviewController::class)->name('receipts.')->group(function () {
            Route::get('penyaluran/{distribution}/bukti', 'show')->name('show');
            Route::get('bukti-penerimaan/{receipt}/foto', 'photo')->whereNumber('receipt')->name('photo');
            Route::post('penyaluran/{distribution}/bukti/{receipt}', 'review')->whereNumber('receipt')->name('review');
        });
        Route::controller(\App\Http\Controllers\Web\ShippingController::class)
            ->prefix('penyaluran/{distribution}/biteship')->name('shipping.')->group(function () {
                Route::get('laporan-bukti/{report}/{item}', \App\Http\Controllers\Web\ReportProofController::class)->middleware(['signed', 'throttle:60,1'])->whereNumber('report')->whereNumber('item')->name('report.proof');

Route::get('/', 'show')->name('show');
                Route::post('/ongkir', 'quote')->middleware('throttle:20,1')->name('quote');
                Route::post('/pesan', 'book')->middleware('throttle:6,1')->name('book');
                Route::post('/lacak', 'track')->middleware('throttle:20,1')->name('track');
            });
        Route::post('firebase/session', [\App\Http\Controllers\Api\FirebaseController::class, 'session']);
        Route::post('firebase/device', [\App\Http\Controllers\Api\FirebaseController::class, 'device']);
        Route::get('firebase/inbox', function (Request $request, \App\Support\SupportInbox $inbox) {
            return ['unread' => $inbox->threads($request->user())->sum('unread'), 'preferences' => ['incoming_message' => \App\Support\AdminNotificationSettings::enabled($request->user()->id, 'incoming_message')]];
        });
        // Bookmarks for the former separate inbox open the single Pesan page.
        Route::get('pesan-aplikasi', function (Request $request) {
            $query = $request->validate(['owner' => ['nullable', 'integer', 'min:1'], 'channel' => ['nullable', 'in:recipient,donor']]);
            return redirect(ManageMessages::getUrl(array_filter($query, fn ($value) => $value !== null)));
        })->name('messages.legacy');

        // Filament retains its login, logout and resource list routes. The new
        // controllers did not include Blade views; reuse the existing admin UI.
        Route::get('management/donations', fn () => redirect(DonationResource::getUrl('index')))->name('donations.index');
        Route::get('donations/{donation}', fn (string $donation) => redirect(DonationResource::getUrl('edit', ['record' => $donation])))->whereNumber('donation')->name('donations.show');
        Route::get('donations/{donation}/proof', [DonationController::class, 'proof'])->name('donations.proof');
        Route::post('donations/{donation}/review', [DonationController::class, 'review'])->name('donations.review');

        Route::get('assistance-policy', fn () => redirect(Settings::getUrl()))->name('assistance-policy.edit');
        Route::put('assistance-policy', [AssistancePolicyController::class, 'update'])->name('assistance-policy.update');

        Route::middleware('throttle:60,1')->group(function () {
            Route::get('management/identity-documents', fn () => redirect(IdentityDocumentResource::getUrl('index')))->name('identity-documents.index');
            Route::get('identity-documents/{identityDocument}', fn (string $identityDocument) => redirect(IdentityDocumentResource::getUrl('edit', ['record' => $identityDocument])))->whereNumber('identityDocument')->name('identity-documents.show');
            Route::get('identity-documents/{identityDocument}/file', [IdentityDocumentController::class, 'file'])->name('identity-documents.file');
        });

        Route::get('management/users', fn () => redirect(UserResource::getUrl('index')))->name('users.index');
        Route::get('users/{user}', fn (string $user) => redirect(UserResource::getUrl('edit', ['record' => $user])))->whereNumber('user')->name('users.show');
        Route::post('users/{user}/block', [UserController::class, 'block'])->name('users.block');
        Route::post('users/{user}/unblock', [UserController::class, 'unblock'])->name('users.unblock');
    });
});
require __DIR__ . '/praktikum.php';
