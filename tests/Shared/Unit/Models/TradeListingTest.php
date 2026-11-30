<?php

declare(strict_types=1);

use Shared\Enums\InventoryItemType;
use Shared\Enums\ListingStatus;
use Shared\Enums\OfferStatus;
use Shared\Models\Move;
use Shared\Models\Pokemon;
use Shared\Models\TradeListing;
use Shared\Models\TradeOffer;
use Shared\Models\TradeOfferItem;
use Shared\Models\User;

it('links a listing to its seller, pokemon and offers', function () {
    $seller  = User::factory()->create();
    $listing = TradeListing::factory()->for($seller)->create();
    $offer   = TradeOffer::factory()->for($listing, 'listing')->create();

    expect($listing->user->is($seller))->toBeTrue()
        ->and($listing->pokemon->user_id)->toBe($seller->id)
        ->and($listing->pokemon->is_on_trade_hold)->toBeTrue()
        ->and($listing->offers->modelKeys())->toBe([$offer->id])
        ->and($seller->tradeListings->modelKeys())->toBe([$listing->id]);
});

it('links an offer to its offerer, pokemon and items', function () {
    $offerer = User::factory()->create();
    $offer   = TradeOffer::factory()->for($offerer)->create();
    $pokemon = Pokemon::factory()->for($offerer)->onTradeHold()->create();
    $tm      = Move::factory()->create();
    $item    = TradeOfferItem::factory()->for($offer, 'offer')->forItem($tm)->create(['quantity' => 3]);

    $offer->pokemon()->attach($pokemon);

    expect($offer->user->is($offerer))->toBeTrue()
        ->and($offer->listing->offers->modelKeys())->toBe([$offer->id])
        ->and($offer->pokemon->modelKeys())->toBe([$pokemon->id])
        ->and($offer->items->modelKeys())->toBe([$item->id])
        ->and($item->item_type)->toBe(InventoryItemType::TM)
        ->and($item->item->is($tm))->toBeTrue()
        ->and($offerer->tradeOffers->modelKeys())->toBe([$offer->id]);
});

it('keeps only open listings and pending offers in their scopes', function () {
    $open = TradeListing::factory()->create();
    TradeListing::factory()->withStatus(ListingStatus::TRADED)->create();

    $pending = TradeOffer::factory()->for($open, 'listing')->create();
    TradeOffer::factory()->for($open, 'listing')->withStatus(OfferStatus::DECLINED)->create();

    expect(TradeListing::query()->open()->pluck('id')->all())->toBe([$open->id])
        ->and(TradeOffer::query()->pending()->pluck('id')->all())->toBe([$pending->id]);
});
