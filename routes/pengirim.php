<?php

declare(strict_types=1);

use App\Enums\Role;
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
    });
