<?php

declare(strict_types=1);

use App\BattleTower\Http\Web\Controllers\BattleTowerController;
use App\BattleTower\Http\Web\Controllers\ClimbTowerFloorController;
use App\BattleTower\Http\Web\Controllers\QuitTowerRunController;
use App\BattleTower\Http\Web\Controllers\ReorderTowerTeamController;
use App\BattleTower\Http\Web\Controllers\StartTowerRunController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('/battle-tower')->group(function (): void {
    Route::get('/', [BattleTowerController::class, 'index'])->name('index');

    Route::post('/runs', StartTowerRunController::class)->name('runs.store');
    Route::post('/runs/climb', ClimbTowerFloorController::class)->name('runs.climb');
    Route::post('/runs/order', ReorderTowerTeamController::class)->name('runs.reorder');
    Route::delete('/runs', QuitTowerRunController::class)->name('runs.destroy');
});
