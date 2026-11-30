<?php

declare(strict_types=1);

use App\Notifications\Http\Web\Controllers\MarkNotificationsAsReadController;
use App\Notifications\Http\Web\Controllers\NotificationsController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('/notifications')->group(function (): void {
    Route::get('/', [NotificationsController::class, 'index'])->name('index');

    Route::post('/read', MarkNotificationsAsReadController::class)->name('read');
});
