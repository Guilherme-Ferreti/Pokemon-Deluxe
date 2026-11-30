<?php

declare(strict_types=1);

use App\Missions\Http\Web\Controllers\MissionsController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('/missions')->group(function (): void {
    Route::get('/', [MissionsController::class, 'index'])->name('index');
});
