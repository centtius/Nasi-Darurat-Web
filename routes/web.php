<?php

use App\Filament\Resources\DonationResource;
use App\Filament\Resources\IdentityDocumentResource;
use App\Filament\Resources\UserResource;
use App\Http\Controllers\Web\AssistancePolicyController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DonationController;
use App\Http\Controllers\Web\IdentityDocumentController;
use App\Http\Controllers\Web\UserController;
use App\Models\AssistancePolicy;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));

Route::prefix('web-admin')->name('web-admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'show'])->name('login');
        Route::post('login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1')->name('login.submit');
    });

    Route::middleware(['auth', 'staff.role:super_admin'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    });
});

Route::middleware(['auth', 'staff.role:super_admin'])->group(function () {
        // Donasi
        Route::get('/admin/donations', [DonationController::class, 'index'])->name('donations.index');
        Route::get('/admin/donations/{donation}', [DonationController::class, 'show'])->name('donations.show');
        Route::get('/admin/donations/{donation}/proof', [DonationController::class, 'proof'])->name('donations.proof');
        Route::post('/admin/donations/{donation}/review', [DonationController::class, 'review'])->name('donations.review');

        // Aturan/kuota bantuan (satu baris tunggal)
        Route::get('/admin/assistance-policy', [AssistancePolicyController::class, 'edit'])->name('assistance-policy.edit');
        Route::put('/admin/assistance-policy', [AssistancePolicyController::class, 'update'])->name('assistance-policy.update');

        Route::middleware('throttle:60,1')->group(function () {
            Route::get('/admin/identity-documents', [IdentityDocumentController::class, 'index'])->name('identity-documents.index');
            Route::get('/admin/identity-documents/{identityDocument}', [IdentityDocumentController::class, 'show'])->name('identity-documents.show');
            Route::get('/admin/identity-documents/{identityDocument}/file', [IdentityDocumentController::class, 'file'])->name('identity-documents.file');
        });

        // Akun
        Route::get('/admin/users',[UserController::class, 'index'])->name('users.index');
        Route::get('/admin/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::post('/admin/users/{user}/block', [UserController::class, 'block'])->name('users.block');
        Route::post('/admin/users/{user}/unblock', [UserController::class, 'unblock'])->name('users.unblock');
});
require __DIR__ . '/praktikum.php';