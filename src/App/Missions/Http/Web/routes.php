<?php

declare(strict_types=1);

use App\Missions\Http\Web\Controllers\ClaimMissionController;
use App\Missions\Http\Web\Controllers\MissionsController;
use App\Missions\Http\Web\Controllers\RerollDailyMissionController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('/missions')->group(function (): void {
    Route::get('/', [MissionsController::class, 'index'])->name('index');

    Route::post('/{userMission}/claim', ClaimMissionController::class)->name('claim');
    Route::post('/{userMission}/reroll', RerollDailyMissionController::class)->name('reroll');
});
