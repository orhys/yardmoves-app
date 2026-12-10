<?php

use App\Http\Controllers\CarController;
use App\Http\Controllers\MoveController;
use App\Http\Controllers\YardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/', [YardController::class, 'index'])->name('home');

    Route::post('moves', [MoveController::class, 'store'])->name('moves.store');
    Route::patch('moves', [MoveController::class, 'update'])->name('moves.update');
    Route::delete('moves/{move}', [MoveController::class, 'destroy'])->name('moves.destroy');
    Route::delete('moves', [MoveController::class, 'clear'])->name('moves.clear');

    Route::post('cars', [CarController::class, 'store'])->name('cars.store');
    Route::patch('cars/{car}', [CarController::class, 'update'])->name('cars.update');
    Route::delete('cars/{car}', [CarController::class, 'destroy'])->name('cars.destroy');

    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
