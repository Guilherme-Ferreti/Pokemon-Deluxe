<?php

declare(strict_types=1);

use App\Trading\Http\Web\Controllers\CreateListingController;
use App\Trading\Http\Web\Controllers\TradeMarketController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('/trading')->group(function (): void {
    Route::get('/', [TradeMarketController::class, 'index'])->name('index');

    Route::post('/listings', CreateListingController::class)->name('listings.store');
});
