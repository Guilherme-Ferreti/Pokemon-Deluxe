<?php

declare(strict_types=1);

use App\Trading\Actions\CancelListingAction;
use App\Trading\Actions\CreateListingAction;
use App\Trading\Actions\MakeOfferAction;
use App\Trading\Exceptions\ListingNotOpenException;
use App\Trading\Notifications\OfferDeclined;
use App\Trading\ValueObjects\OfferedItem;
use Illuminate\Support\Facades\Notification;
use Shared\Enums\ListingStatus;
use Shared\Enums\OfferStatus;
use Shared\Models\InventoryItem;
use Shared\Models\Pokemon;
use Shared\Models\SpecialItem;
use Shared\Models\TradeListing;
use Shared\Models\User;

it('cancels an open listing, keeping the fee, releasing the hold and declining the offers', function () {
    $seller     = User::factory()->create(['money' => 500]);
    $listed     = Pokemon::factory()->for($seller)->inBox()->create();
    $listing    = new CreateListingAction()->handle($seller, $listed, null);
    $offerer    = User::factory()->create();
    $offered    = Pokemon::factory()->for($offerer)->inBox()->create();
    $boostStone = SpecialItem::factory()->boostStone()->create();
    $stones     = InventoryItem::factory()->for($offerer)->specialItem($boostStone)->create(['quantity' => 3]);
    $offer      = new MakeOfferAction()->handle($offerer, $listing, [$offered->id], [new OfferedItem($boostStone, 3)]);

    Notification::fake();

    new CancelListingAction()->handle($listing);

    expect($listing->fresh()->status)->toBe(ListingStatus::CANCELLED)
        ->and($seller->fresh()->money)->toBe(0)
        ->and($listed->fresh())->is_on_trade_hold->toBeFalse()->user_id->toBe($seller->id)
        ->and($offer->fresh()->status)->toBe(OfferStatus::DECLINED)
        ->and($offered->fresh()->is_on_trade_hold)->toBeFalse()
        ->and($stones->fresh()->quantity)->toBe(3);

    Notification::assertSentTo($offerer, OfferDeclined::class);
    Notification::assertNotSentTo($seller, OfferDeclined::class);
});

it('refuses a listing that is no longer open', function (ListingStatus $status) {
    $listing = TradeListing::factory()->withStatus($status)->create();

    expect(fn () => new CancelListingAction()->handle($listing))->toThrow(ListingNotOpenException::class)
        ->and($listing->fresh()->status)->toBe($status);
})->with([ListingStatus::TRADED, ListingStatus::CANCELLED, ListingStatus::EXPIRED]);
