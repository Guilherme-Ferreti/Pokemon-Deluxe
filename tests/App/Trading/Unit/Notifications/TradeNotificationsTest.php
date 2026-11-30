<?php

declare(strict_types=1);

use App\Trading\Notifications\ListingExpired;
use App\Trading\Notifications\ListingTraded;
use App\Trading\Notifications\OfferAccepted;
use App\Trading\Notifications\OfferDeclined;
use App\Trading\Notifications\OfferReceived;
use Shared\Base\GameNotification;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\TradeListing;
use Shared\Models\TradeOffer;
use Shared\Models\User;

it('stores a short message and a link for each trade notification', function (Closure $makeNotification, string $message, string $routeName, array $routeParameters) {
    $seller  = User::factory()->create(['name' => 'Erika']);
    $gible   = Pokemon::factory()->for($seller)->for(Species::factory()->create(['name' => 'Gible']))->shiny()->onTradeHold()->create();
    $listing = TradeListing::factory()->for($seller)->for($gible)->create(['fee' => 1_500]);
    $offer   = TradeOffer::factory()->for($listing, 'listing')->for(User::factory()->create(['name' => 'Misty']))->create();

    /** @var GameNotification $notification */
    $notification = $makeNotification($listing, $offer);

    expect($notification->toDatabase($seller))->toBe([
        'message'         => $message,
        'routeName'       => $routeName,
        'routeParameters' => $routeParameters === ['listing'] ? ['listing' => $listing->id] : $routeParameters,
    ])->and($notification->via($seller))->toBe(['database']);
})->with([
    'offer received'  => [fn (TradeListing $listing, TradeOffer $offer) => new OfferReceived($offer), 'Misty made an offer on your Shiny Gible', 'trading.web.listings.show', ['listing']],
    'offer accepted'  => [fn (TradeListing $listing, TradeOffer $offer) => new OfferAccepted($offer), 'Erika accepted your offer for Shiny Gible', 'trading.web.mine', ['tab' => 'history']],
    'offer declined'  => [fn (TradeListing $listing, TradeOffer $offer) => new OfferDeclined($offer), 'Erika declined your offer for Shiny Gible', 'trading.web.mine', ['tab' => 'history']],
    'listing traded'  => [fn (TradeListing $listing, TradeOffer $offer) => new ListingTraded($offer), 'Your Shiny Gible was traded to Misty', 'trading.web.mine', ['tab' => 'history']],
    'listing expired' => [fn (TradeListing $listing, TradeOffer $offer) => new ListingExpired($listing), 'Your Shiny Gible listing expired. ₽ 1,500 refunded.', 'trading.web.mine', ['tab' => 'history']],
]);
