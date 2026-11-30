<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Shared\Enums\BattleStatus;
use Shared\Enums\PokemonType;
use Shared\Enums\Region;
use Shared\Enums\TrainerRole;
use Shared\Models\Battle;
use Shared\Models\EliteFourRun;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\Trainer;
use Shared\Models\TrainerPokemon;
use Shared\Models\TrainerVictory;
use Shared\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('redirects guests to login', function () {
    get(route('trainers.web.gyms.index'))->assertRedirectToRoute('auth.web.login.create');
});

it('shows the region gyms with their teams, won badges, the Elite Four and the party', function () {
    $user  = User::factory()->create();
    $party = Pokemon::factory()->for($user)->inParty()->shiny()->create(['party_position' => 1, 'level' => 36]);
    Pokemon::factory()->for($user)->inBox()->create();

    $onix  = Species::factory()->create(['name' => 'Onix']);
    $brock = Trainer::factory()->gymLeader(Region::JOHTO, position: 1, gymType: PokemonType::ROCK)->create(['name' => 'Brock', 'badge_name' => 'Boulder Badge', 'payout' => 2_000]);
    TrainerPokemon::factory()->for($brock)->for($onix)->create(['position' => 1, 'level' => 14, 'is_shiny' => true]);
    $misty = Trainer::factory()->gymLeader(Region::JOHTO, position: 2, gymType: PokemonType::WATER)->has(TrainerPokemon::factory()->count(2)->sequence(['position' => 1], ['position' => 2]), 'team')->create(['name' => 'Misty']);
    TrainerVictory::factory()->for($user)->for($brock)->create();

    $lance   = Trainer::factory()->gymLeader(Region::JOHTO)->create(['name' => 'Lance', 'role' => TrainerRole::CHAMPION, 'position' => 5, 'badge_name' => null, 'gym_type' => null]);
    $lorelei = Trainer::factory()->gymLeader(Region::JOHTO)->create(['name' => 'Lorelei', 'role' => TrainerRole::ELITE_FOUR, 'position' => 1, 'badge_name' => null, 'gym_type' => null]);
    Trainer::factory()->gymLeader(Region::KANTO)->create();

    actingAs($user);

    get(route('trainers.web.gyms.index', ['region' => 'johto']))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Trainers/pages/Gyms/Index/index')
            ->where('region', 'johto')
            ->has('regions', count(Region::cases()))
            ->where('regions.1', ['value' => 'johto', 'label' => 'Johto'])
            ->where('badgeCount', 1)
            ->has('gyms', 2)
            ->where('gyms.0.id', $brock->id)
            ->where('gyms.0.fullName', 'Gym Leader Brock')
            ->where('gyms.0.badgeName', 'Boulder Badge')
            ->where('gyms.0.gymType', 'rock')
            ->where('gyms.0.payout', 2_000)
            ->where('gyms.0.teamSize', 1)
            ->where('gyms.0.isWon', true)
            ->where('gyms.0.team.0.name', 'Shiny Onix')
            ->where('gyms.0.team.0.level', 14)
            ->where('gyms.1.id', $misty->id)
            ->where('gyms.1.isWon', false)
            ->has('eliteFour.members', 2)
            ->where('eliteFour.members.0.id', $lorelei->id)
            ->where('eliteFour.members.1.id', $lance->id)
            ->where('eliteFour.members.1.role', 'champion')
            ->where('eliteFour.isChampionBeaten', false)
            ->where('eliteFour.championPrize', 30_000)
            ->where('eliteFour.run', null)
            ->where('eliteFour.activeRunRegion', null)
            ->has('party', 1)
            ->where('party.0.id', $party->id)
            ->where('party.0.name', $party->getDisplayName())
            ->where('party.0.isShiny', true)
            ->where('isBattleInProgress', false)
        );
});

it('shows Kanto by default and for an unknown region', function (array $query) {
    actingAs(User::factory()->create());

    get(route('trainers.web.gyms.index', $query))
        ->assertInertia(fn (Assert $page) => $page->where('region', 'kanto'));
})->with([
    'no region'      => [[]],
    'unknown region' => [['region' => 'orre']],
]);

it('counts only this player\'s badges and champion wins', function () {
    $user     = User::factory()->create();
    $leader   = Trainer::factory()->gymLeader()->create();
    $champion = Trainer::factory()->gymLeader()->create(['role' => TrainerRole::CHAMPION, 'position' => 5]);
    TrainerVictory::factory()->for(User::factory())->for($leader)->create();
    TrainerVictory::factory()->for($user)->for($champion)->create();

    actingAs($user);

    get(route('trainers.web.gyms.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('badgeCount', 0)
            ->where('gyms.0.isWon', false)
            ->where('eliteFour.isChampionBeaten', true)
        );
});

it('says when a battle is in progress', function () {
    $user = User::factory()->create();
    Battle::factory()->for($user)->create(['status' => BattleStatus::ONGOING]);

    actingAs($user);

    get(route('trainers.web.gyms.index'))
        ->assertInertia(fn (Assert $page) => $page->where('isBattleInProgress', true));
});

it('shows the active Elite Four run in its own region only', function (string $shownRegion, ?array $expectedRun) {
    $user = User::factory()->create();
    EliteFourRun::factory()->for($user)->atStage(3)->create(['region' => Region::JOHTO]);
    EliteFourRun::factory()->atStage(4)->create(['region' => Region::KANTO]);

    actingAs($user);

    get(route('trainers.web.gyms.index', ['region' => $shownRegion]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('eliteFour.run', $expectedRun)
            ->where('eliteFour.activeRunRegion', 'johto')
        );
})->with([
    'the run\'s region' => ['johto', ['stage' => 3]],
    'another region'    => ['kanto', null],
]);
