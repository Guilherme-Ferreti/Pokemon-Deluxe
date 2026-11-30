<?php

declare(strict_types=1);

use App\Trading\Actions\AcceptOfferAction;
use App\Trading\Actions\CreateListingAction;
use App\Trading\Actions\MakeOfferAction;
use App\Trading\Events\TradeCompleted;
use App\Trading\Exceptions\ListingNotOpenException;
use App\Trading\Exceptions\OfferNotPendingException;
use App\Trading\Exceptions\TradeBoxFullException;
use App\Trading\Notifications\OfferAccepted;
use App\Trading\Notifications\OfferDeclined;
use App\Trading\ValueObjects\OfferedItem;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Shared\Enums\ListingStatus;
use Shared\Enums\OfferStatus;
use Shared\Models\InventoryItem;
use Shared\Models\Move;
use Shared\Models\Pokemon;
use Shared\Models\SpecialItem;
use Shared\Models\User;

beforeEach(function () {
    $this->seller  = User::factory()->create(['name' => 'Ash', 'money' => 500]);
    $this->offerer = User::factory()->create(['name' => 'Misty']);

    Pokemon::factory()->for($this->seller)->inParty()->create(['party_position' => 1]);

    $this->listed  = Pokemon::factory()->for($this->seller)->inParty()->shiny()->boosted(30)->withActiveMoves(3)->create(['party_position' => 2, 'level' => 48, 'original_user_id' => $this->seller->id]);
    $this->listing = new CreateListingAction()->handle($this->seller, $this->listed, 'Shiny Dragon types');

    $this->offered    = Pokemon::factory()->for($this->offerer)->inBox()->withActiveMoves(2)->create(['level' => 30, 'original_user_id' => $this->offerer->id]);
    $this->boostStone = SpecialItem::factory()->boostStone()->create();
    InventoryItem::factory()->for($this->offerer)->specialItem($this->boostStone)->create(['quantity' => 5]);
    $this->offer = new MakeOfferAction()->handle($this->offerer, $this->listing, [$this->offered->id], [new OfferedItem($this->boostStone, 5)]);

    Notification::fake();
    Event::fake([TradeCompleted::class]);
});

it('swaps the pokemon, moves the items and keeps everything about the traded pokemon', function () {
    $listedMoves  = $this->listed->knownMoves()->pluck('moves.id', 'moves.id')->all();
    $offeredMoves = $this->offered->knownMoves()->pluck('moves.id', 'moves.id')->all();

    new AcceptOfferAction()->handle($this->offer);

    expect($this->listed->fresh())
        ->user_id->toBe($this->offerer->id)
        ->original_user_id->toBe($this->seller->id)
        ->level->toBe(48)
        ->boost->toBe(30)
        ->is_shiny->toBeTrue()
        ->in_party->toBeFalse()
        ->is_on_trade_hold->toBeFalse()
        ->and($this->listed->knownMoves()->pluck('moves.id', 'moves.id')->all())->toEqual($listedMoves)
        ->and($this->offered->fresh())
        ->user_id->toBe($this->seller->id)
        ->original_user_id->toBe($this->offerer->id)
        ->level->toBe(30)
        ->in_party->toBeFalse()
        ->is_on_trade_hold->toBeFalse()
        ->and($this->offered->knownMoves()->pluck('moves.id', 'moves.id')->all())->toEqual($offeredMoves)
        ->and($this->seller->inventoryItems()->forItem($this->boostStone)->value('quantity'))->toBe(5)
        ->and($this->offerer->inventoryItems()->forItem($this->boostStone)->value('quantity'))->toBe(0)
        ->and($this->listing->fresh())->status->toBe(ListingStatus::TRADED)->traded_at->not->toBeNull()
        ->and($this->offer->fresh()->status)->toBe(OfferStatus::ACCEPTED);
});

it('declines every other pending offer and gives their pokemon and items back', function () {
    $brock      = User::factory()->create();
    $onix       = Pokemon::factory()->for($brock)->inBox()->create();
    $tm         = Move::factory()->create();
    $tmStack    = InventoryItem::factory()->for($brock)->tm($tm)->create(['quantity' => 1]);
    $otherOffer = new MakeOfferAction()->handle($brock, $this->listing, [$onix->id], [new OfferedItem($tm, 1)]);

    new AcceptOfferAction()->handle($this->offer);

    expect($otherOffer->fresh()->status)->toBe(OfferStatus::DECLINED)
        ->and($onix->fresh())->user_id->toBe($brock->id)->is_on_trade_hold->toBeFalse()
        ->and($tmStack->fresh()->quantity)->toBe(1);

    Notification::assertSentTo($brock, OfferDeclined::class);
});

it('notifies the offerer and announces the trade', function () {
    new AcceptOfferAction()->handle($this->offer);

    Notification::assertSentTo($this->offerer, OfferAccepted::class);
    Notification::assertNotSentTo($this->seller, OfferAccepted::class);

    Event::assertDispatched(TradeCompleted::class, fn (TradeCompleted $event) => $event->listingId === $this->listing->id
        && $event->offerId === $this->offer->id
        && $event->sellerId === $this->seller->id
        && $event->offererId === $this->offerer->id);
});

it("refuses when a player's Box would overflow and changes nothing", function (string $fullPlayer, string $message) {
    Config::set('game.user.max_box_size', 3);

    $player = $fullPlayer === 'seller' ? $this->seller : $this->offerer;
    $extras = $fullPlayer === 'seller' ? 1 : 2;
    Pokemon::factory()->for($player)->inBox()->count($extras)->create();

    if ($fullPlayer === 'seller') {
        $this->offer->pokemon()->attach(Pokemon::factory()->for($this->offerer)->onTradeHold()->create());
    } else {
        $this->offer->pokemon()->detach();
    }

    expect(fn () => new AcceptOfferAction()->handle($this->offer))->toThrow(TradeBoxFullException::class, $message)
        ->and($this->listed->fresh()->user_id)->toBe($this->seller->id)
        ->and($this->offered->fresh()->user_id)->toBe($this->offerer->id)
        ->and($this->listing->fresh()->status)->toBe(ListingStatus::OPEN)
        ->and($this->offer->fresh()->status)->toBe(OfferStatus::PENDING);

    Notification::assertNothingSent();
    Event::assertNotDispatched(TradeCompleted::class);
})->with([
    'seller'  => ['seller', "Your Box is full, so this trade can't happen."],
    'offerer' => ['offerer', "Misty's Box is full, so this trade can't happen."],
]);

it('refuses a second accept', function () {
    new AcceptOfferAction()->handle($this->offer);

    expect(fn () => new AcceptOfferAction()->handle($this->offer))->toThrow(ListingNotOpenException::class);
});

it('refuses an offer that is no longer pending', function () {
    $this->offer->update(['status' => OfferStatus::WITHDRAWN]);

    expect(fn () => new AcceptOfferAction()->handle($this->offer))->toThrow(OfferNotPendingException::class)
        ->and($this->listing->fresh()->status)->toBe(ListingStatus::OPEN);
});
