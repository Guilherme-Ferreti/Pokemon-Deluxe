<?php

declare(strict_types=1);

use App\Trading\Actions\ExpireListingAction;
use App\Trading\Actions\MakeOfferAction;
use App\Trading\Exceptions\ListingNotOpenException;
use App\Trading\Notifications\ListingExpired;
use App\Trading\Notifications\OfferDeclined;
use Illuminate\Support\Facades\Notification;
use Shared\Enums\ListingStatus;
use Shared\Enums\OfferStatus;
use Shared\Models\Pokemon;
use Shared\Models\TradeListing;
use Shared\Models\User;

it('expires a past-due listing, refunding the fee, releasing the hold, declining the offers and notifying the seller', function () {
    $seller  = User::factory()->create(['money' => 100]);
    $listing = TradeListing::factory()->for($seller)->expiringAt(now()->subMinute())->create(['fee' => 500]);
    $offerer = User::factory()->create();
    $offered = Pokemon::factory()->for($offerer)->inBox()->create();
    $offer   = new MakeOfferAction()->handle($offerer, $listing, [$offered->id], []);

    Notification::fake();

    new ExpireListingAction()->handle($listing);

    expect($listing->fresh()->status)->toBe(ListingStatus::EXPIRED)
        ->and($seller->fresh()->money)->toBe(600)
        ->and($listing->pokemon->fresh()->is_on_trade_hold)->toBeFalse()
        ->and($offer->fresh()->status)->toBe(OfferStatus::DECLINED)
        ->and($offered->fresh()->is_on_trade_hold)->toBeFalse();

    Notification::assertSentTo($seller, ListingExpired::class);
    Notification::assertSentTo($offerer, OfferDeclined::class);
});

it('refuses a listing that is no longer open', function () {
    Notification::fake();

    $listing = TradeListing::factory()->withStatus(ListingStatus::TRADED)->expiringAt(now()->subMinute())->create();

    expect(fn () => new ExpireListingAction()->handle($listing))->toThrow(ListingNotOpenException::class);

    Notification::assertNothingSent();
});

it('refuses a listing that has not expired yet', function () {
    new ExpireListingAction()->handle(TradeListing::factory()->expiringAt(now()->addMinute())->create());
})->throws(LogicException::class, 'has not expired yet');
