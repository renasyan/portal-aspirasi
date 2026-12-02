<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Http\Controllers\Pengirim\AspirationController;
use App\Http\Controllers\Pengirim\HistoryController;
use App\Http\Controllers\Pengirim\HomeController;
use Illuminate\Support\Facades\Route;

$submitterRoles = implode('|', [
    Role::Siswa->value,
    Role::Ortu->value,
    Role::Guru->value,
]);

Route::middleware(['auth', "role:{$submitterRoles}"])
    ->name('pengirim.')
    ->group(function (): void {
        Route::get('/', HomeController::class)->name('home');
        Route::get('/aspirasi/baru', [AspirationController::class, 'create'])->name('aspirations.create');
        Route::post('/aspirasi', [AspirationController::class, 'store'])->name('aspirations.store');
        Route::get('/riwayat', [HistoryController::class, 'index'])->name('history.index');
        Route::get('/riwayat/{aspiration}', [HistoryController::class, 'show'])->name('history.show');
    });
