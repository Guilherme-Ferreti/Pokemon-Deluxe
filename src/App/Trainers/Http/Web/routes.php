<?php

declare(strict_types=1);

use App\Trainers\Http\Web\Controllers\ChallengeTrainerController;
use App\Trainers\Http\Web\Controllers\TrainersController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('/trainers')->group(function (): void {
    Route::get('/', [TrainersController::class, 'index'])->name('index');

    Route::post('/{trainer}/challenge', ChallengeTrainerController::class)->name('challenge');
});
