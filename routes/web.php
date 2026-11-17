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

Route::prefix('admin')->name('admin.')->group(function () {
    Route::post('login', [AuthController::class, 'login'])
        ->middleware(['guest', 'throttle:5,1'])->name('login.submit');

    Route::middleware(['auth', 'active', 'staff.role:super_admin'])->group(function () {
        // Filament retains its login, logout and resource list routes. The new
        // controllers did not include Blade views; reuse the existing admin UI.
        Route::get('management/donations', fn () => redirect(DonationResource::getUrl('index')))->name('donations.index');
        Route::get('donations/{donation}', fn (string $donation) => redirect(DonationResource::getUrl('edit', ['record' => $donation])))->whereNumber('donation')->name('donations.show');
        Route::get('donations/{donation}/proof', [DonationController::class, 'proof'])->name('donations.proof');
        Route::post('donations/{donation}/review', [DonationController::class, 'review'])->name('donations.review');

        Route::get('assistance-policy', fn () => response()->json(['data' => AssistancePolicy::findOrFail(1)]))->name('assistance-policy.edit');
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
