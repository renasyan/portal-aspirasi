<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KpiDashboardController;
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
        Route::get('/kpi', [KpiDashboardController::class, 'index'])->name('kpi.index');
        Route::get('/kpi/export/pdf', [KpiDashboardController::class, 'exportPdf'])->name('kpi.export.pdf');
        Route::get('/kpi/export/csv', [KpiDashboardController::class, 'exportCsv'])->name('kpi.export.csv');

        Route::prefix('akun')
            ->middleware('role:'.Role::Pj->value)
            ->name('accounts.')
            ->group(function (): void {
                Route::get('/', [AccountController::class, 'index'])->name('index');
                Route::post('/import', [AccountController::class, 'import'])->name('import');
                Route::patch('/{user}/email', [AccountController::class, 'updateEmail'])->name('email');
                Route::post('/send-code', [AccountController::class, 'sendCode'])->name('send-code');
                Route::post('/activate', [AccountController::class, 'activate'])->name('activate');
            });
    });
