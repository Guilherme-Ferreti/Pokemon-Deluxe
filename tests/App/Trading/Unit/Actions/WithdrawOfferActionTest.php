<?php

declare(strict_types=1);

use App\Trading\Actions\MakeOfferAction;
use App\Trading\Actions\WithdrawOfferAction;
use App\Trading\Exceptions\OfferNotPendingException;
use App\Trading\ValueObjects\OfferedItem;
use Illuminate\Support\Facades\Notification;
use Shared\Enums\OfferStatus;
use Shared\Models\InventoryItem;
use Shared\Models\Pokemon;
use Shared\Models\SpecialItem;
use Shared\Models\TradeListing;
use Shared\Models\TradeOffer;
use Shared\Models\User;

it('withdraws a pending offer, releasing the pokemon and returning the items', function () {
    $offerer    = User::factory()->create();
    $pokemon    = Pokemon::factory()->for($offerer)->inBox()->create();
    $boostStone = SpecialItem::factory()->boostStone()->create();
    $stones     = InventoryItem::factory()->for($offerer)->specialItem($boostStone)->create(['quantity' => 8]);
    $offer      = new MakeOfferAction()->handle($offerer, TradeListing::factory()->create(), [$pokemon->id], [new OfferedItem($boostStone, 5)]);

    Notification::fake();

    new WithdrawOfferAction()->handle($offer);

    expect($offer->fresh()->status)->toBe(OfferStatus::WITHDRAWN)
        ->and($pokemon->fresh())->is_on_trade_hold->toBeFalse()->in_party->toBeFalse()
        ->and($stones->fresh()->quantity)->toBe(8);

    Notification::assertNothingSent();
});

it('refuses an offer that is no longer pending', function (OfferStatus $status) {
    $pokemon = Pokemon::factory()->inBox()->create();
    $offer   = TradeOffer::factory()->withStatus($status)->create(['user_id' => $pokemon->user_id]);
    $offer->pokemon()->attach($pokemon);

    expect(fn () => new WithdrawOfferAction()->handle($offer))->toThrow(OfferNotPendingException::class)
        ->and($offer->fresh()->status)->toBe($status);
})->with([OfferStatus::ACCEPTED, OfferStatus::DECLINED, OfferStatus::WITHDRAWN]);
