<?php

declare(strict_types=1);

use App\Trading\Http\Web\Controllers\AcceptOfferController;
use App\Trading\Http\Web\Controllers\CreateListingController;
use App\Trading\Http\Web\Controllers\DeclineOfferController;
use App\Trading\Http\Web\Controllers\MakeOfferController;
use App\Trading\Http\Web\Controllers\MyTradesController;
use App\Trading\Http\Web\Controllers\TradeListingController;
use App\Trading\Http\Web\Controllers\TradeMarketController;
use App\Trading\Http\Web\Controllers\WithdrawOfferController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('/trading')->group(function (): void {
    Route::get('/', [TradeMarketController::class, 'index'])->name('index');
    Route::get('/mine', [MyTradesController::class, 'index'])->name('mine');

    Route::post('/listings', CreateListingController::class)->name('listings.store');
    Route::get('/listings/{listing}', [TradeListingController::class, 'show'])->name('listings.show');
    Route::delete('/listings/{listing}', [TradeListingController::class, 'destroy'])->name('listings.destroy');

    Route::post('/listings/{listing}/offers', MakeOfferController::class)->name('offers.store');
    Route::delete('/offers/{offer}', WithdrawOfferController::class)->name('offers.destroy');
    Route::post('/offers/{offer}/accept', AcceptOfferController::class)->name('offers.accept');
    Route::post('/offers/{offer}/decline', DeclineOfferController::class)->name('offers.decline');
});
