<?php

declare(strict_types=1);

use App\Trading\Actions\DeclineOfferAction;
use App\Trading\Actions\MakeOfferAction;
use App\Trading\Exceptions\OfferNotPendingException;
use App\Trading\Notifications\OfferDeclined;
use App\Trading\ValueObjects\OfferedItem;
use Illuminate\Support\Facades\Notification;
use Shared\Enums\OfferStatus;
use Shared\Models\InventoryItem;
use Shared\Models\Move;
use Shared\Models\Pokemon;
use Shared\Models\TradeListing;
use Shared\Models\TradeOffer;
use Shared\Models\User;

it('declines a pending offer, giving back the pokemon and items and notifying the offerer', function () {
    $offerer = User::factory()->create();
    $first   = Pokemon::factory()->for($offerer)->inBox()->create();
    $second  = Pokemon::factory()->for($offerer)->inBox()->create();
    $tm      = Move::factory()->create();
    $tms     = InventoryItem::factory()->for($offerer)->tm($tm)->create(['quantity' => 2]);
    $offer   = new MakeOfferAction()->handle($offerer, TradeListing::factory()->create(), [$first->id, $second->id], [new OfferedItem($tm, 2)]);

    Notification::fake();

    new DeclineOfferAction()->handle($offer);

    expect($offer->fresh()->status)->toBe(OfferStatus::DECLINED)
        ->and($first->fresh()->is_on_trade_hold)->toBeFalse()
        ->and($second->fresh()->is_on_trade_hold)->toBeFalse()
        ->and($tms->fresh()->quantity)->toBe(2);

    Notification::assertSentTo($offerer, OfferDeclined::class);
    Notification::assertCount(1);
});

it('refuses an offer that is no longer pending', function () {
    Notification::fake();

    $offer = TradeOffer::factory()->withStatus(OfferStatus::WITHDRAWN)->create();

    expect(fn () => new DeclineOfferAction()->handle($offer))->toThrow(OfferNotPendingException::class);

    Notification::assertNothingSent();
});
