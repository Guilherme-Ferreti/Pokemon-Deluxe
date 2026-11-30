<?php

declare(strict_types=1);

use App\Inventory\Exceptions\InsufficientInventoryException;
use App\Pokemon\Exceptions\PartyCannotBeEmptyException;
use App\Trading\Actions\MakeOfferAction;
use App\Trading\Exceptions\EmptyOfferException;
use App\Trading\Exceptions\ListingNotOpenException;
use App\Trading\Exceptions\OfferAlreadyMadeException;
use App\Trading\Exceptions\OfferTooLargeException;
use App\Trading\Exceptions\OwnListingOfferException;
use App\Trading\Exceptions\PokemonNotTradeableException;
use App\Trading\Notifications\OfferReceived;
use App\Trading\ValueObjects\OfferedItem;
use Illuminate\Support\Facades\Notification;
use Shared\Enums\InventoryItemType;
use Shared\Enums\ListingStatus;
use Shared\Enums\OfferStatus;
use Shared\Models\Battle;
use Shared\Models\InventoryItem;
use Shared\Models\Move;
use Shared\Models\Pokemon;
use Shared\Models\SpecialItem;
use Shared\Models\TowerRun;
use Shared\Models\TradeListing;
use Shared\Models\TradeOffer;
use Shared\Models\User;

use function Pest\Laravel\assertDatabaseCount;

beforeEach(function () {
    Notification::fake();

    $this->seller     = User::factory()->create();
    $this->listing    = TradeListing::factory()->for($this->seller)->create();
    $this->offerer    = User::factory()->create();
    $this->boostStone = SpecialItem::factory()->boostStone()->create();
    $this->stones     = InventoryItem::factory()->for($this->offerer)->specialItem($this->boostStone)->create(['quantity' => 8]);
});

it('makes an offer, putting the pokemon on hold and setting the items aside', function () {
    $boxed   = Pokemon::factory()->for($this->offerer)->inBox()->create();
    $first   = Pokemon::factory()->for($this->offerer)->inParty()->create(['party_position' => 1]);
    $offered = Pokemon::factory()->for($this->offerer)->inParty()->create(['party_position' => 2]);
    $third   = Pokemon::factory()->for($this->offerer)->inParty()->create(['party_position' => 3]);

    $offer = new MakeOfferAction()->handle($this->offerer, $this->listing, [$boxed->id, $offered->id], [new OfferedItem($this->boostStone, 5)]);

    expect($offer->fresh())
        ->trade_listing_id->toBe($this->listing->id)
        ->user_id->toBe($this->offerer->id)
        ->status->toBe(OfferStatus::PENDING)
        ->and($offer->pokemon->modelKeys())->toEqualCanonicalizing([$boxed->id, $offered->id])
        ->and($offer->items->sole())
        ->item_type->toBe(InventoryItemType::SPECIAL_ITEM)
        ->item_id->toBe($this->boostStone->id)
        ->quantity->toBe(5)
        ->and($this->stones->fresh()->quantity)->toBe(3)
        ->and($boxed->fresh()->is_on_trade_hold)->toBeTrue()
        ->and($offered->fresh())->is_on_trade_hold->toBeTrue()->in_party->toBeFalse()->party_position->toBeNull()
        ->and($this->offerer->pokemon()->inPartyOrder()->pluck('party_position', 'id')->all())->toBe([$first->id => 1, $third->id => 2]);

    Notification::assertSentTo($this->seller, OfferReceived::class);
});

it('makes an offer of items only', function () {
    $offer = new MakeOfferAction()->handle($this->offerer, $this->listing, [], [new OfferedItem($this->boostStone, 8)]);

    expect($offer->items)->toHaveCount(1)
        ->and($offer->pokemon)->toBeEmpty()
        ->and($this->stones->fresh()->quantity)->toBe(0);
});

it('refuses an offer that breaks a rule and changes nothing', function (Closure $makeOffer, string $exception) {
    $pokemon = Pokemon::factory()->for($this->offerer)->inBox()->create();

    expect(fn () => $makeOffer($this, $pokemon))->toThrow($exception)
        ->and($pokemon->fresh()->is_on_trade_hold)->toBeFalse()
        ->and($this->stones->fresh()->quantity)->toBe(8);

    assertDatabaseCount(TradeOffer::class, 0);

    Notification::assertNothingSent();
})->with([
    'own listing' => [
        fn ($test, Pokemon $pokemon) => new MakeOfferAction()->handle($test->seller, $test->listing, [], [new OfferedItem($test->boostStone, 1)]),
        OwnListingOfferException::class,
    ],
    'listing not open' => [
        function ($test, Pokemon $pokemon) {
            $test->listing->update(['status' => ListingStatus::CANCELLED]);

            return new MakeOfferAction()->handle($test->offerer, $test->listing, [$pokemon->id], [new OfferedItem($test->boostStone, 1)]);
        },
        ListingNotOpenException::class,
    ],
    'empty offer' => [
        fn ($test, Pokemon $pokemon) => new MakeOfferAction()->handle($test->offerer, $test->listing, [], []),
        EmptyOfferException::class,
    ],
    'more than 6 pokemon' => [
        fn ($test, Pokemon $pokemon) => new MakeOfferAction()->handle($test->offerer, $test->listing, [$pokemon->id, ...Pokemon::factory()->for($test->offerer)->inBox()->count(6)->create()->modelKeys()], []),
        OfferTooLargeException::class,
    ],
    'more than 10 different items' => [
        function ($test, Pokemon $pokemon) {
            $tms = Move::factory()->count(10)->create()->each(fn (Move $tm) => InventoryItem::factory()->for($test->offerer)->tm($tm)->create(['quantity' => 1]));

            return new MakeOfferAction()->handle($test->offerer, $test->listing, [$pokemon->id], [new OfferedItem($test->boostStone, 1), ...$tms->map(fn (Move $tm) => new OfferedItem($tm, 1))->all()]);
        },
        OfferTooLargeException::class,
    ],
    'locked pokemon' => [
        function ($test, Pokemon $pokemon) {
            $pokemon->update(['is_locked' => true]);

            return new MakeOfferAction()->handle($test->offerer, $test->listing, [$pokemon->id], [new OfferedItem($test->boostStone, 1)]);
        },
        PokemonNotTradeableException::class,
    ],
    'pokemon in an ongoing battle' => [
        function ($test, Pokemon $pokemon) {
            Battle::factory()->for($test->offerer)->withPlayerPokemonIds([$pokemon->id])->create();

            return new MakeOfferAction()->handle($test->offerer, $test->listing, [$pokemon->id], [new OfferedItem($test->boostStone, 1)]);
        },
        PokemonNotTradeableException::class,
    ],
    'pokemon in an active Battle Tower run' => [
        function ($test, Pokemon $pokemon) {
            TowerRun::factory()->for($test->offerer)->withTeam([$pokemon, ...Pokemon::factory()->for($test->offerer)->inBox()->count(5)->create()])->create();

            return new MakeOfferAction()->handle($test->offerer, $test->listing, [$pokemon->id], [new OfferedItem($test->boostStone, 1)]);
        },
        PokemonNotTradeableException::class,
    ],
    'last party pokemon' => [
        function ($test, Pokemon $pokemon) {
            $pokemon->update(['in_party' => true, 'party_position' => 1]);

            return new MakeOfferAction()->handle($test->offerer, $test->listing, [$pokemon->id], [new OfferedItem($test->boostStone, 1)]);
        },
        PartyCannotBeEmptyException::class,
    ],
    'items not owned' => [
        fn ($test, Pokemon $pokemon) => new MakeOfferAction()->handle($test->offerer, $test->listing, [$pokemon->id], [new OfferedItem($test->boostStone, 9)]),
        InsufficientInventoryException::class,
    ],
]);

it('refuses a second pending offer on the same listing', function () {
    new MakeOfferAction()->handle($this->offerer, $this->listing, [], [new OfferedItem($this->boostStone, 1)]);
    $pokemon = Pokemon::factory()->for($this->offerer)->inBox()->create();

    expect(fn () => new MakeOfferAction()->handle($this->offerer, $this->listing, [$pokemon->id], []))->toThrow(OfferAlreadyMadeException::class)
        ->and($pokemon->fresh()->is_on_trade_hold)->toBeFalse();

    assertDatabaseCount(TradeOffer::class, 1);
});

it('allows a new offer after the earlier one was withdrawn', function () {
    TradeOffer::factory()->for($this->listing, 'listing')->for($this->offerer)->withStatus(OfferStatus::WITHDRAWN)->create();

    $offer = new MakeOfferAction()->handle($this->offerer, $this->listing, [], [new OfferedItem($this->boostStone, 1)]);

    expect($offer->status)->toBe(OfferStatus::PENDING);
});

it("refuses another player's pokemon", function () {
    new MakeOfferAction()->handle($this->offerer, $this->listing, [Pokemon::factory()->inBox()->create()->id], []);
})->throws(InvalidArgumentException::class, 'do not belong to the player');
