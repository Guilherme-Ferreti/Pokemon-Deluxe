<?php

declare(strict_types=1);

use App\Trading\Actions\AcceptOfferAction;
use App\Trading\Actions\CreateListingAction;
use App\Trading\Actions\MakeOfferAction;
use App\Trading\ValueObjects\OfferedItem;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Shared\Enums\ListingStatus;
use Shared\Enums\OfferStatus;
use Shared\Enums\PokemonType;
use Shared\Models\InventoryItem;
use Shared\Models\Pokemon;
use Shared\Models\SpecialItem;
use Shared\Models\Species;
use Shared\Models\TradeListing;
use Shared\Models\TradeOffer;
use Shared\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\travel;

beforeEach(function () {
    Notification::fake();

    $this->viewer = User::factory()->create();
});

/**
 * @param  array<string, mixed>  $pokemonAttributes
 * @param  array<string, mixed>  $speciesAttributes
 */
function listPokemon(array $pokemonAttributes = [], array $speciesAttributes = []): TradeListing
{
    $seller  = User::factory()->create();
    $pokemon = Pokemon::factory()->for($seller)->for(Species::factory()->create($speciesAttributes))->onTradeHold()->create($pokemonAttributes);

    return TradeListing::factory()->for($seller)->for($pokemon)->create();
}

it('shows open listings newest first with the pokemon details, seller, offer count and time left', function () {
    $older = listPokemon();
    travel(1)->hours();
    $seller = User::factory()->create(['name' => 'Ash']);
    $newer  = TradeListing::factory()->for($seller)->expiringAt(now()->addDays(6)->addHour())->create();
    TradeOffer::factory()->for($newer, 'listing')->count(3)->create();
    TradeOffer::factory()->for($newer, 'listing')->withStatus(OfferStatus::DECLINED)->create();
    TradeListing::factory()->withStatus(ListingStatus::CANCELLED)->create();
    TradeListing::factory()->expiringAt(now()->subMinute())->create();

    actingAs($this->viewer)
        ->get(route('trading.web.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Trading/pages/Market/Index/index')
            ->has('listings.data', 2)
            ->where('listings.data.0.id', $newer->id)
            ->where('listings.data.0.pokemon.id', $newer->pokemon_id)
            ->where('listings.data.0.pokemon.name', $newer->pokemon->getDisplayName())
            ->where('listings.data.0.pokemon.level', $newer->pokemon->level)
            ->hasAll(['listings.data.0.pokemon.stats', 'listings.data.0.pokemon.activeMoves', 'listings.data.0.pokemon.knownMoves', 'listings.data.0.pokemon.pokeball', 'listings.data.0.pokemon.originalTrainerName'])
            ->where('listings.data.0.sellerName', 'Ash')
            ->where('listings.data.0.offerCount', 3)
            ->where('listings.data.0.timeLeft', '6 days')
            ->where('listings.data.1.id', $older->id));
});

it('filters the listings', function (array $query, Closure $matching) {
    $match   = $matching();
    $noMatch = listPokemon(['is_shiny' => false, 'boost' => 0, 'level' => 5], ['name' => 'Rattata', 'types' => [PokemonType::NORMAL]]);

    actingAs($this->viewer)
        ->get(route('trading.web.index', $query))
        ->assertInertia(fn (Assert $page) => $page
            ->has('listings.data', 1)
            ->where('listings.data.0.id', $match->id));
})->with([
    'species name'  => [['search' => 'gib'], fn () => listPokemon(['level' => 5], ['name' => 'Gible'])],
    'types'         => [['types' => ['dragon', 'ground']], fn () => listPokemon(['level' => 5], ['types' => [PokemonType::DRAGON, PokemonType::GROUND]])],
    'shiny'         => [['isShiny' => 1], fn () => listPokemon(['is_shiny' => true, 'level' => 5])],
    'minimum boost' => [['minBoost' => 20], fn () => listPokemon(['boost' => 20, 'level' => 5])],
    'minimum level' => [['minLevel' => 50], fn () => listPokemon(['level' => 50])],
]);

it('shares the active filters and the filter options', function () {
    actingAs($this->viewer)
        ->get(route('trading.web.index', ['search' => ' gible ', 'types' => ['dragon', 'fire', 'water'], 'isShiny' => 1, 'minBoost' => 500, 'minLevel' => -3]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.active', [
                'search'   => 'gible',
                'types'    => ['dragon', 'fire'],
                'isShiny'  => true,
                'minBoost' => 100,
                'minLevel' => null,
            ])
            ->where('filters.options.minBoost.1', ['label' => '+20 or more', 'value' => 20])
            ->where('filters.options.minLevel.4', ['label' => 'Lv 50 or more', 'value' => 50]));
});

it('lists the latest public trades', function () {
    $seller = User::factory()->create(['name' => 'Misty', 'money' => 500]);
    $buyer  = User::factory()->create(['name' => 'Brock']);
    Pokemon::factory()->for($seller)->inParty()->create(['party_position' => 1]);
    $gible = Pokemon::factory()->for($seller)->for(Species::factory()->create(['name' => 'Gible']))->shiny()->inBox()->create(['level' => 48, 'boost' => 30]);
    $onix  = Pokemon::factory()->for($buyer)->for(Species::factory()->create(['name' => 'Onix']))->regular()->inBox()->create(['level' => 100, 'boost' => 50]);
    $stone = SpecialItem::factory()->boostStone()->create(['name' => 'Boost Stone']);
    InventoryItem::factory()->for($buyer)->specialItem($stone)->create(['quantity' => 10]);
    $listing = new CreateListingAction()->handle($seller, $gible, null);
    $offer   = new MakeOfferAction()->handle($buyer, $listing, [$onix->id], [new OfferedItem($stone, 10)]);
    new AcceptOfferAction()->handle($offer);
    TradeListing::factory()->withStatus(ListingStatus::CANCELLED)->create();

    actingAs($this->viewer)
        ->get(route('trading.web.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('recentTrades', 1)
            ->where('recentTrades.0', [
                'id'             => $listing->id,
                'sellerId'       => $seller->id,
                'sellerName'     => 'Misty',
                'buyerId'        => $buyer->id,
                'buyerName'      => 'Brock',
                'listedPokemon'  => ['name' => 'Shiny Gible', 'level' => 48, 'boost' => 30, 'isShiny' => true],
                'offeredPokemon' => [['name' => 'Onix', 'level' => 100, 'boost' => 50, 'isShiny' => false]],
                'offeredItems'   => ['10 Boost Stones'],
                'tradedAgo'      => 'just now',
            ]));
});

it('sends guests to the login page', function () {
    get(route('trading.web.index'))->assertRedirect(route('auth.web.login.create'));
});
