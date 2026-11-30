<?php

declare(strict_types=1);

use Shared\Enums\BattleStatus;
use Shared\Enums\BattleType;
use Shared\Enums\EliteFourRunStatus;
use Shared\Enums\Region;
use Shared\Models\Battle;
use Shared\Models\EliteFourRun;
use Shared\Models\Move;
use Shared\Models\Pokemon;
use Shared\Models\Trainer;
use Shared\Models\TrainerPokemon;
use Shared\Models\TrainerVictory;
use Shared\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\delete;
use function Pest\Laravel\post;

beforeEach(function () {
    $this->lorelei = Trainer::factory()->eliteFourMember(Region::KANTO, position: 1)->create(['name' => 'Lorelei']);
    $this->bruno   = Trainer::factory()->eliteFourMember(Region::KANTO, position: 2)->create(['name' => 'Bruno']);

    $tackle = Move::factory()->create();
    TrainerPokemon::factory()->for($this->lorelei)->create(['move_slugs' => [$tackle->slug]]);
    TrainerPokemon::factory()->for($this->bruno)->create(['move_slugs' => [$tackle->slug]]);
});

it('redirects guests to login', function () {
    post(route('trainers.web.elite-four.start', ['region' => 'kanto']))->assertRedirectToRoute('auth.web.login.create');
    post(route('trainers.web.elite-four.continue'))->assertRedirectToRoute('auth.web.login.create');
    delete(route('trainers.web.elite-four.quit'))->assertRedirectToRoute('auth.web.login.create');
});

it('starts a run and its first battle', function () {
    $user = User::factory()->create();
    Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create(['party_position' => 1]);
    TrainerVictory::factory()->for($user)->for(Trainer::factory()->gymLeader(Region::KANTO))->create();

    actingAs($user)
        ->post(route('trainers.web.elite-four.start', ['region' => 'kanto']))
        ->assertRedirectToRoute('battle.web.show');

    $run    = EliteFourRun::query()->sole();
    $battle = Battle::query()->sole();

    expect($run->stage)->toBe(1)
        ->and($run->battle_id)->toBe($battle->id)
        ->and($battle->type)->toBe(BattleType::ELITE_FOUR)
        ->and($battle->state->trainerId)->toBe($this->lorelei->id);
});

it('warns when badges are missing', function () {
    $user = User::factory()->create();
    Trainer::factory()->gymLeader(Region::KANTO)->create();

    actingAs($user)
        ->from(route('trainers.web.gyms.index'))
        ->post(route('trainers.web.elite-four.start', ['region' => 'kanto']))
        ->assertRedirect(route('trainers.web.gyms.index'))
        ->assertInertiaFlash('toast.message', 'Earn all Kanto badges to challenge its Elite Four.');

    assertDatabaseCount(EliteFourRun::class, 0);
});

it('returns 404 for an unknown region', function () {
    actingAs(User::factory()->create())
        ->post(route('trainers.web.elite-four.start', ['region' => 'orre']))
        ->assertNotFound();
});

it('continues the active run against the next member', function () {
    $user = User::factory()->create();
    Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create(['party_position' => 1]);
    $run = EliteFourRun::factory()->for($user)->atStage(2)->create();
    EliteFourRun::factory()->atStage(1)->create();

    actingAs($user)
        ->post(route('trainers.web.elite-four.continue'))
        ->assertRedirectToRoute('battle.web.show');

    expect(Battle::query()->sole()->state->trainerId)->toBe($this->bruno->id)
        ->and($run->fresh()?->battle_id)->toBe(Battle::query()->sole()->id);
});

it('warns when continuing or quitting without an active run', function (string $method, string $routeName) {
    $user = User::factory()->create();
    EliteFourRun::factory()->for($user)->ended(EliteFourRunStatus::LOST)->create();
    EliteFourRun::factory()->create();

    actingAs($user)
        ->from(route('trainers.web.gyms.index'))
        ->{$method}(route($routeName))
        ->assertRedirect(route('trainers.web.gyms.index'))
        ->assertInertiaFlash('toast.message', 'You have no Elite Four run in progress.');

    assertDatabaseCount(Battle::class, 0);
})->with([
    'continue' => ['post', 'trainers.web.elite-four.continue'],
    'quit'     => ['delete', 'trainers.web.elite-four.quit'],
]);

it('quits the active run and goes back to the region\'s gyms', function () {
    $user = User::factory()->create();
    $run  = EliteFourRun::factory()->for($user)->atStage(3)->create(['region' => Region::KANTO]);

    actingAs($user)
        ->delete(route('trainers.web.elite-four.quit'))
        ->assertRedirect(route('trainers.web.gyms.index', ['region' => 'kanto']))
        ->assertInertiaFlash('toast.message', 'Your Kanto Elite Four run is over. Next time you start again from Lorelei.');

    expect($run->fresh()?->status)->toBe(EliteFourRunStatus::QUIT);
});

it('warns when quitting during the run\'s battle', function () {
    $user   = User::factory()->create();
    $battle = Battle::factory()->for($user)->create(['type' => BattleType::ELITE_FOUR, 'status' => BattleStatus::ONGOING]);
    $run    = EliteFourRun::factory()->for($user)->create(['battle_id' => $battle->id]);

    actingAs($user)
        ->from(route('battle.web.show'))
        ->delete(route('trainers.web.elite-four.quit'))
        ->assertRedirect(route('battle.web.show'))
        ->assertInertiaFlash('toast.type', 'warning');

    expect($run->fresh()?->status)->toBe(EliteFourRunStatus::ACTIVE);
});
