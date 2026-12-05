<?php

declare(strict_types=1);

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\ProfileController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', function (Request $request): RedirectResponse {
    $role = $request->user()?->primaryRole();

    abort_if($role === null, 403);

    return redirect()->route($role->homeRoute());
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('/lampiran/{attachment}', AttachmentController::class)
    ->middleware(['auth', 'signed'])
    ->name('attachments.show');

require __DIR__.'/auth.php';
require __DIR__.'/pengirim.php';
require __DIR__.'/admin.php';
