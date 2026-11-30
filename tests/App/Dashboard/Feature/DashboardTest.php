<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Shared\Enums\BattleStatus;
use Shared\Enums\BattleType;
use Shared\Enums\CatchSource;
use Shared\Enums\ListingStatus;
use Shared\Enums\OfferStatus;
use Shared\Models\Battle;
use Shared\Models\CaptureFeedEntry;
use Shared\Models\Incubation;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\TowerRun;
use Shared\Models\TradeListing;
use Shared\Models\TradeOffer;
use Shared\Models\User;
use Shared\Models\UserMission;
use Shared\ValueObjects\BattleSide;
use Shared\ValueObjects\BattleState;
use Shared\ValueObjects\Combatant;
use Shared\ValueObjects\IncubatorIndex;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\travel;

/**
 * @param  array<string, mixed>  $attributes
 */
function returningPlayer(array $attributes = []): User
{
    $player = User::factory()->create($attributes);
    Battle::factory()->for($player)->create(['status' => BattleStatus::WON]);

    return $player;
}

function battleStateWith(?string $opponentSpeciesId = null, ?string $trainerName = null): BattleState
{
    $state    = Battle::factory()->make()->state;
    $opponent = $state->opponentSide->activeCombatant();

    return new BattleState(
        turn: 1,
        playerSide: $state->playerSide,
        opponentSide: new BattleSide([new Combatant(
            pokemonId: null,
            speciesId: $opponentSpeciesId ?? $opponent->speciesId,
            level: $opponent->level,
            boost: 0,
            isShiny: false,
            gender: $opponent->gender,
            types: $opponent->types,
            moveIds: $opponent->moveIds,
            maxHp: $opponent->maxHp,
            currentHp: $opponent->currentHp,
            ailment: null,
            ailmentTurnsLeft: 0,
            confusionTurnsLeft: 0,
            hasEnteredField: true,
            usedOncePerBattleMoveIds: [],
        )], 0),
        isAwaitingSendOut: false,
        log: [],
        trainerName: $trainerName,
    );
}

it('redirects guests to login', function () {
    get(route('dashboard.web.home'))->assertRedirectToRoute('auth.web.login.create');
});

it('shows all caught up when nothing waits', function () {
    actingAs(returningPlayer())
        ->get(route('dashboard.web.home'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/pages/Dashboard/index')
            ->where('waitingItems', []));
});

it('invites a brand-new player to explore and to their first missions', function () {
    actingAs(User::factory()->create())
        ->get(route('dashboard.web.home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('waitingItems', [
                ['kind' => 'explore', 'text' => 'Start exploring to find wild Pokémon.', 'url' => route('exploration.web.index'), 'linkLabel' => 'Explore'],
                ['kind' => 'daily-missions', 'text' => 'Your first daily missions are ready.', 'url' => route('missions.web.index'), 'linkLabel' => 'Go'],
            ]));
});

it('names the wild pokemon of an ongoing battle', function () {
    $player = returningPlayer();
    $pidgey = Species::factory()->create(['name' => 'Pidgey']);
    Battle::factory()->for($player)->create(['type' => BattleType::WILD, 'state' => battleStateWith(opponentSpeciesId: $pidgey->id)]);

    actingAs($player)
        ->get(route('dashboard.web.home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('waitingItems', [
                ['kind' => 'battle', 'text' => "You're in the middle of a battle with a wild Pidgey.", 'url' => route('battle.web.show'), 'linkLabel' => 'Go'],
            ]));
});

it('names the trainer of an ongoing battle', function () {
    $player = returningPlayer();
    Battle::factory()->for($player)->create(['type' => BattleType::GYM, 'state' => battleStateWith(trainerName: 'Leader Brock')]);

    actingAs($player)
        ->get(route('dashboard.web.home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('waitingItems.0.text', "You're in the middle of a battle with Leader Brock."));
});

it('counts eggs ready to hatch and hatched pokemon ready to catch', function () {
    $player = returningPlayer(['purchased_incubator_indexes' => array_map(fn (int $index) => new IncubatorIndex($index), [1, 2, 3, 4])]);
    Incubation::factory()->for($player)->readyToHatch()->count(2)->sequence(['incubator_index' => new IncubatorIndex(1)], ['incubator_index' => new IncubatorIndex(2)])->create();
    Incubation::factory()->for($player)->readyToCatch()->create(['incubator_index' => new IncubatorIndex(3)]);
    Incubation::factory()->for($player)->incubating(now()->addHour())->create(['incubator_index' => new IncubatorIndex(4)]);
    travel(1)->minutes();

    actingAs($player)
        ->get(route('dashboard.web.home'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('waitingItems', 2)
            ->where('waitingItems.0', ['kind' => 'eggs', 'text' => '2 eggs are ready to hatch.', 'url' => route('pokemon.web.nursery'), 'linkLabel' => 'Go'])
            ->where('waitingItems.1.text', '1 hatched Pokémon is ready to catch.'));
});

it('counts rewards to claim', function () {
    $player = returningPlayer();
    UserMission::factory()->for($player)->completed()->count(3)->create();
    UserMission::factory()->for($player)->claimed()->create();

    actingAs($player)
        ->get(route('dashboard.web.home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('waitingItems', [
                ['kind' => 'rewards', 'text' => '3 rewards to claim.', 'url' => route('missions.web.index'), 'linkLabel' => 'Go'],
            ]));
});

it('lists pending offers on each open listing', function () {
    $player = returningPlayer();
    $gible  = Pokemon::factory()->for($player)->for(Species::factory()->create(['name' => 'Gible']))->shiny()->onTradeHold()->create();
    $onix   = Pokemon::factory()->for($player)->for(Species::factory()->create(['name' => 'Onix']))->regular()->onTradeHold()->create();
    $single = TradeListing::factory()->for($player)->for($gible)->create(['created_at' => now()->subHour()]);
    $busy   = TradeListing::factory()->for($player)->for($onix)->create();
    TradeOffer::factory()->for($single, 'listing')->for(User::factory()->create(['name' => 'Misty']))->create();
    TradeOffer::factory()->for($single, 'listing')->withStatus(OfferStatus::DECLINED)->create();
    TradeOffer::factory()->for($busy, 'listing')->count(3)->create();
    TradeOffer::factory()->for(TradeListing::factory()->for($player)->withStatus(ListingStatus::CANCELLED), 'listing')->create();

    actingAs($player)
        ->get(route('dashboard.web.home'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('waitingItems', 2)
            ->where('waitingItems.0', ['kind' => 'offers', 'text' => 'Misty made an offer on your Shiny Gible.', 'url' => route('trading.web.listings.show', $single), 'linkLabel' => 'Go'])
            ->where('waitingItems.1.text', '3 offers on your Onix.'));
});

it('points to an active tower run unless its battle is already listed', function () {
    $player = returningPlayer();
    TowerRun::factory()->for($player)->atFloor(38)->create();

    actingAs($player)
        ->get(route('dashboard.web.home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('waitingItems', [
                ['kind' => 'tower-run', 'text' => 'Your Battle Tower run is waiting at floor 38.', 'url' => route('battle-tower.web.index'), 'linkLabel' => 'Go'],
            ]));

    Battle::factory()->for($player)->create(['type' => BattleType::BATTLE_TOWER]);

    actingAs($player)
        ->get(route('dashboard.web.home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('waitingItems', [
                ['kind' => 'battle', 'text' => "You're in the middle of a Battle Tower battle.", 'url' => route('battle.web.show'), 'linkLabel' => 'Go'],
            ]));
});

it("shows today's daily missions with the reset time and streak", function () {
    $player  = returningPlayer();
    $mission = UserMission::factory()->for($player)->create(['description' => 'Catch 4 Water Pokémon', 'target' => 4, 'progress' => 3]);

    actingAs($player)
        ->get(route('dashboard.web.home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('dailyMissions.missions', [[
                'id'          => $mission->id,
                'difficulty'  => $mission->difficulty?->value,
                'description' => 'Catch 4 Water Pokémon',
                'progress'    => 3,
                'target'      => 4,
                'isCompleted' => false,
            ]])
            ->where('dailyMissions.resetsAt', today()->addDay()->toIso8601String())
            ->where('dailyMissions.streak', 0));
});

it('loads the latest captures and recent trades as deferred props', function () {
    $misty    = User::factory()->create(['name' => 'Misty']);
    $gyarados = Species::factory()->create(['name' => 'Gyarados']);
    $capture  = CaptureFeedEntry::factory()->for($misty)->for($gyarados)->create(['level' => 34, 'is_shiny' => true, 'source' => CatchSource::WILD, 'created_at' => now()->subMinutes(2)]);
    CaptureFeedEntry::factory()->count(10)->create(['created_at' => now()->subDay()]);
    $trades = TradeListing::factory()->withStatus(ListingStatus::TRADED)->count(6)->create(['traded_at' => now()->subHour()]);
    $trades->each(fn (TradeListing $listing) => TradeOffer::factory()->for($listing, 'listing')->withStatus(OfferStatus::ACCEPTED)->create());

    actingAs(returningPlayer())
        ->get(route('dashboard.web.home'))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('latestCaptures')
            ->missing('recentTrades')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('latestCaptures', 10)
                ->where('latestCaptures.0', [
                    'id'          => $capture->id,
                    'playerId'    => $misty->id,
                    'playerName'  => 'Misty',
                    'verb'        => 'caught',
                    'pokemonName' => 'Shiny Gyarados',
                    'level'       => 34,
                    'portrait'    => $gyarados->getDisplayPortrait(true),
                    'capturedAgo' => '2 minutes ago',
                ])
                ->has('recentTrades', 5)));
});
