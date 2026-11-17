<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Praktikum\DummyArtisanController;
use App\Http\Controllers\Praktikum\DummyManualController;

Route::get('/dummy-artisan', [DummyArtisanController::class, 'index']);

Route::get('/dummy-manual', [DummyManualController::class, 'index']);

