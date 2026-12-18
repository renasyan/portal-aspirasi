<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AspirationReviewController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KpiDashboardController;
use App\Http\Controllers\Admin\QueueActionController;
use App\Http\Controllers\Admin\QueueController;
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

        Route::get('/antrean', QueueController::class)->name('queue.index');
        Route::get('/antrean/ekspor', [QueueActionController::class, 'export'])->name('queue.export');
        Route::post('/antrean/aksi-massal', [QueueActionController::class, 'bulk'])->name('queue.bulk');
        Route::get('/antrean/{aspiration}', [AspirationReviewController::class, 'show'])->name('aspirations.show');

        Route::middleware('role:'.Role::Pj->value)->group(function (): void {
            Route::patch('/antrean/{aspiration}/sentimen', [AspirationReviewController::class, 'correctSentiment'])
                ->name('aspirations.sentiment');
            Route::patch('/antrean/{aspiration}/kategori', [AspirationReviewController::class, 'correctCategory'])
                ->name('aspirations.category');
            Route::patch('/antrean/{aspiration}/prioritas', [AspirationReviewController::class, 'setPriority'])
                ->name('aspirations.priority');
            Route::post('/antrean/{aspiration}/teruskan', [AspirationReviewController::class, 'forward'])
                ->name('aspirations.forward');
            Route::post('/antrean/{aspiration}/apresiasi', [AspirationReviewController::class, 'acknowledgeAppreciation'])
                ->name('aspirations.appreciate');
            Route::post('/antrean/{aspiration}/tindak-lanjut', [AspirationReviewController::class, 'followUp'])
                ->name('aspirations.follow-up');
            Route::post('/antrean/{aspiration}/selesai', [AspirationReviewController::class, 'resolve'])
                ->name('aspirations.resolve');
        });

        Route::middleware('role:'.Role::Ks->value)->group(function (): void {
            Route::post('/antrean/{aspiration}/setujui', [AspirationReviewController::class, 'approve'])
                ->name('aspirations.approve');
            Route::post('/antrean/{aspiration}/tolak', [AspirationReviewController::class, 'reject'])
                ->name('aspirations.reject');
        });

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
