<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\MinerController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Authentication, logout and 2FA routes are registered by Laravel Fortify.

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [MinerController::class, 'index'])->name('dashboard');

    Route::post('/miners', [MinerController::class, 'store'])->name('miners.store');
    Route::get('/miners/{miner}', [MinerController::class, 'show'])->name('miners.show');
    Route::patch('/miners/{miner}/pool', [MinerController::class, 'updatePool'])
        ->middleware('throttle:pool-updates')
        ->name('miners.pool.update');

    Route::get('/audit-log', AuditLogController::class)->name('audit.index');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/profile/avatar', [ProfileController::class, 'showAvatar'])->name('profile.avatar.show');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])
        ->middleware('throttle:avatar-uploads')
        ->name('profile.avatar.update');
});
