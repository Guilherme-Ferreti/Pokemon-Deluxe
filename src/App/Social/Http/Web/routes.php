<?php

declare(strict_types=1);

use App\Social\Http\Web\Controllers\PlayerController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('/players')->group(function (): void {
    Route::get('/', [PlayerController::class, 'index'])->name('players.index');
    Route::get('/{user}', [PlayerController::class, 'show'])->name('players.show');
});
