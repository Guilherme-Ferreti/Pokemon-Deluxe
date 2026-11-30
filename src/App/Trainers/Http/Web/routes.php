<?php

declare(strict_types=1);

use App\Trainers\Http\Web\Controllers\ChallengeGymController;
use App\Trainers\Http\Web\Controllers\ChallengeTrainerController;
use App\Trainers\Http\Web\Controllers\ContinueEliteFourRunController;
use App\Trainers\Http\Web\Controllers\GymsController;
use App\Trainers\Http\Web\Controllers\QuitEliteFourRunController;
use App\Trainers\Http\Web\Controllers\StartEliteFourRunController;
use App\Trainers\Http\Web\Controllers\TrainersController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('/trainers')->group(function (): void {
    Route::get('/', [TrainersController::class, 'index'])->name('index');

    Route::post('/{trainer}/challenge', ChallengeTrainerController::class)->name('challenge');
});

Route::middleware('auth')->prefix('/gyms')->group(function (): void {
    Route::get('/', [GymsController::class, 'index'])->name('gyms.index');

    Route::post('/elite-four/continue', ContinueEliteFourRunController::class)->name('elite-four.continue');

    Route::delete('/elite-four', QuitEliteFourRunController::class)->name('elite-four.quit');

    Route::post('/{region}/elite-four', StartEliteFourRunController::class)->name('elite-four.start');

    Route::post('/{trainer}/challenge', ChallengeGymController::class)->name('gyms.challenge');
});
