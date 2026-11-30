<?php

declare(strict_types=1);

use App\Trading\Actions\CreateListingAction;
use App\Trading\Actions\MakeOfferAction;
use App\Trading\ValueObjects\OfferedItem;
use Illuminate\Support\Facades\Notification;
use Shared\Enums\ListingStatus;
use Shared\Enums\OfferStatus;
use Shared\Models\InventoryItem;
use Shared\Models\Pokemon;
use Shared\Models\SpecialItem;
use Shared\Models\Species;
use Shared\Models\TradeListing;
use Shared\Models\TradeOffer;
use Shared\Models\User;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    Notification::fake();

    $this->seller = User::factory()->create(['name' => 'Ash', 'money' => 500]);
    Pokemon::factory()->for($this->seller)->inParty()->create(['party_position' => 1]);
    $this->gible   = Pokemon::factory()->for($this->seller)->for(Species::factory()->create(['name' => 'Gible']))->regular()->inBox()->create();
    $this->listing = new CreateListingAction()->handle($this->seller, $this->gible, null);

    $this->offerer = User::factory()->create(['name' => 'Misty']);
    Pokemon::factory()->for($this->offerer)->inParty()->create(['party_position' => 1]);
    $this->dratini   = Pokemon::factory()->for($this->offerer)->for(Species::factory()->create(['name' => 'Dratini']))->regular()->inBox()->create();
    $this->stone     = SpecialItem::factory()->boostStone()->create(['name' => 'Boost Stone']);
    $this->inventory = InventoryItem::factory()->for($this->offerer)->specialItem($this->stone)->create(['quantity' => 9]);
});

function makeOffer(User $offerer, TradeListing $listing, Pokemon $pokemon, SpecialItem $stone): TradeOffer
{
    return new MakeOfferAction()->handle($offerer, $listing, [$pokemon->id], [new OfferedItem($stone, 5)]);
}

it('redirects guests to login', function (string $method, Closure $url) {
    $this->{$method}($url($this))->assertRedirectToRoute('auth.web.login.create');
})->with([
    'make offer' => ['post', fn ($test) => route('trading.web.offers.store', $test->listing)],
    'withdraw'   => ['delete', fn ($test) => route('trading.web.offers.destroy', makeOffer($test->offerer, $test->listing, $test->dratini, $test->stone))],
    'accept'     => ['post', fn ($test) => route('trading.web.offers.accept', makeOffer($test->offerer, $test->listing, $test->dratini, $test->stone))],
    'decline'    => ['post', fn ($test) => route('trading.web.offers.decline', makeOffer($test->offerer, $test->listing, $test->dratini, $test->stone))],
    'cancel'     => ['delete', fn ($test) => route('trading.web.listings.destroy', $test->listing)],
]);

it('makes an offer with pokemon and items', function () {
    actingAs($this->offerer)
        ->from(route('trading.web.listings.show', $this->listing))
        ->post(route('trading.web.offers.store', $this->listing), [
            'pokemonIds' => [$this->dratini->id],
            'items'      => [['inventoryItemId' => $this->inventory->id, 'quantity' => 5]],
        ])
        ->assertRedirect(route('trading.web.listings.show', $this->listing))
        ->assertInertiaFlash('toast.type', 'success')
        ->assertInertiaFlash('toast.message', 'Ash will see your offer.');

    $offer = TradeOffer::query()->sole();

    expect($offer->user_id)->toBe($this->offerer->id)
        ->and($offer->pokemon->modelKeys())->toBe([$this->dratini->id])
        ->and($offer->items->sole()->quantity)->toBe(5)
        ->and($this->dratini->fresh()->is_on_trade_hold)->toBeTrue()
        ->and($this->inventory->fresh()->quantity)->toBe(4);
});

it('validates the offer', function (Closure $input, string $field) {
    actingAs($this->offerer)
        ->post(route('trading.web.offers.store', $this->listing), $input($this))
        ->assertSessionHasErrors($field);
})->with([
    'missing lists'    => [fn () => [], 'pokemonIds'],
    'repeated pokemon' => [fn ($test) => ['pokemonIds' => [$test->dratini->id, $test->dratini->id], 'items' => []], 'pokemonIds.0'],
    'too many pokemon' => [fn () => ['pokemonIds' => array_map(fn (int $index) => "id-{$index}", range(1, 7)), 'items' => []], 'pokemonIds'],
    'zero quantity'    => [fn ($test) => ['pokemonIds' => [], 'items' => [['inventoryItemId' => $test->inventory->id, 'quantity' => 0]]], 'items.0.quantity'],
]);

it("gives 404 when offering another player's items", function () {
    $foreignItem = InventoryItem::factory()->specialItem($this->stone)->create();

    actingAs($this->offerer)
        ->post(route('trading.web.offers.store', $this->listing), [
            'pokemonIds' => [],
            'items'      => [['inventoryItemId' => $foreignItem->id, 'quantity' => 1]],
        ])
        ->assertNotFound();
});

it('warns when the offer is refused', function (Closure $actor, Closure $input, string $message) {
    actingAs($actor($this))
        ->from(route('trading.web.listings.show', $this->listing))
        ->post(route('trading.web.offers.store', $this->listing), $input($this))
        ->assertInertiaFlash('toast.type', 'warning')
        ->assertInertiaFlash('toast.message', $message);

    expect(TradeOffer::query()->count())->toBe(0);
})->with([
    'empty offer' => [fn ($test) => $test->offerer, fn () => ['pokemonIds' => [], 'items' => []], 'An offer needs at least one Pokémon or item.'],
    'own listing' => [fn ($test) => $test->seller, fn () => ['pokemonIds' => [], 'items' => []], "You can't make an offer on your own listing."],
]);

it('withdraws the own offer', function () {
    $offer = makeOffer($this->offerer, $this->listing, $this->dratini, $this->stone);

    actingAs($this->offerer)
        ->delete(route('trading.web.offers.destroy', $offer))
        ->assertInertiaFlash('toast.title', 'Offer withdrawn');

    expect($offer->fresh()->status)->toBe(OfferStatus::WITHDRAWN)
        ->and($this->inventory->fresh()->quantity)->toBe(9);
});

it("gives 404 when withdrawing someone else's offer", function () {
    actingAs($this->seller)
        ->delete(route('trading.web.offers.destroy', makeOffer($this->offerer, $this->listing, $this->dratini, $this->stone)))
        ->assertNotFound();
});

it('declines an offer on the own listing', function () {
    $offer = makeOffer($this->offerer, $this->listing, $this->dratini, $this->stone);

    actingAs($this->seller)
        ->post(route('trading.web.offers.decline', $offer))
        ->assertInertiaFlash('toast.message', "Misty's offer went back to them.");

    expect($offer->fresh()->status)->toBe(OfferStatus::DECLINED)
        ->and($this->dratini->fresh()->is_on_trade_hold)->toBeFalse();
});

it('accepts an offer on the own listing', function () {
    $offer = makeOffer($this->offerer, $this->listing, $this->dratini, $this->stone);

    actingAs($this->seller)
        ->post(route('trading.web.offers.accept', $offer))
        ->assertInertiaFlash('toast.title', 'Traded!')
        ->assertInertiaFlash('toast.message', 'You traded Gible to Misty.');

    expect($offer->fresh()->status)->toBe(OfferStatus::ACCEPTED)
        ->and($this->listing->fresh()->status)->toBe(ListingStatus::TRADED)
        ->and($this->gible->fresh()->user_id)->toBe($this->offerer->id)
        ->and($this->dratini->fresh()->user_id)->toBe($this->seller->id);
});

it('only lets the seller accept or decline', function (string $routeName) {
    $offer = makeOffer($this->offerer, $this->listing, $this->dratini, $this->stone);

    actingAs($this->offerer)
        ->post(route($routeName, $offer))
        ->assertNotFound();

    expect($offer->fresh()->status)->toBe(OfferStatus::PENDING);
})->with(['trading.web.offers.accept', 'trading.web.offers.decline']);

it('warns when the offer is no longer pending', function () {
    $offer = makeOffer($this->offerer, $this->listing, $this->dratini, $this->stone);
    $offer->update(['status' => OfferStatus::WITHDRAWN]);

    actingAs($this->seller)
        ->from(route('trading.web.listings.show', $this->listing))
        ->post(route('trading.web.offers.accept', $offer))
        ->assertInertiaFlash('toast.type', 'warning');

    expect($this->listing->fresh()->status)->toBe(ListingStatus::OPEN);
});

it('cancels the own listing', function () {
    $offer = makeOffer($this->offerer, $this->listing, $this->dratini, $this->stone);

    actingAs($this->seller)
        ->delete(route('trading.web.listings.destroy', $this->listing))
        ->assertInertiaFlash('toast.message', 'Gible is back in your Box.');

    expect($this->listing->fresh()->status)->toBe(ListingStatus::CANCELLED)
        ->and($offer->fresh()->status)->toBe(OfferStatus::DECLINED)
        ->and($this->seller->fresh()->money)->toBe(0);
});

it("gives 404 when cancelling someone else's listing", function () {
    actingAs($this->offerer)
        ->delete(route('trading.web.listings.destroy', $this->listing))
        ->assertNotFound();

    expect($this->listing->fresh()->status)->toBe(ListingStatus::OPEN);
});
