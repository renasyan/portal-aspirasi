<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

$adminRoles = implode('|', [
    Role::Pj->value,
    Role::Ks->value,
]);

Route::prefix('admin')
    ->middleware(['auth', "role:{$adminRoles}"])
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', DashboardController::class)->name('beranda');
    });
