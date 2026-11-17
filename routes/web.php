<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\AssistancePolicyController;
use App\Http\Controllers\Web\DonationController;
use App\Http\Controllers\Web\IdentityDocumentController;
use App\Http\Controllers\Web\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
    });

    Route::middleware(['auth', 'staff.role:super_admin'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        // Donasi
        Route::get('donations', [DonationController::class, 'index'])->name('donations.index');
        Route::get('donations/{donation}', [DonationController::class, 'show'])->name('donations.show');
        Route::get('donations/{donation}/proof', [DonationController::class, 'proof'])->name('donations.proof');
        Route::post('donations/{donation}/review', [DonationController::class, 'review'])->name('donations.review');

        // Aturan/kuota bantuan (satu baris tunggal)
        Route::get('assistance-policy', [AssistancePolicyController::class, 'edit'])->name('assistance-policy.edit');
        Route::put('assistance-policy', [AssistancePolicyController::class, 'update'])->name('assistance-policy.update');

        // KTP (data sensitif, akses tercatat di log)
        Route::middleware('throttle:60,1')->group(function () {
            Route::get('identity-documents', [IdentityDocumentController::class, 'index'])->name('identity-documents.index');
            Route::get('identity-documents/{identityDocument}', [IdentityDocumentController::class, 'show'])->name('identity-documents.show');
            Route::get('identity-documents/{identityDocument}/file', [IdentityDocumentController::class, 'file'])->name('identity-documents.file');
        });

        // Akun
        Route::get('users',[UserController::class, 'index'])->name('users.index');
        Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::post('users/{user}/block', [UserController::class, 'block'])->name('users.block');
        Route::post('users/{user}/unblock', [UserController::class, 'unblock'])->name('users.unblock');
    });
});