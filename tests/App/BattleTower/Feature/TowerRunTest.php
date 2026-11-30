<?php

declare(strict_types=1);

use Shared\Enums\BattleStatus;
use Shared\Enums\BattleType;
use Shared\Enums\TowerRunStatus;
use Shared\Models\Battle;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\TowerRun;
use Shared\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\delete;
use function Pest\Laravel\post;

it('redirects guests to login', function () {
    post(route('battle-tower.web.runs.store'))->assertRedirectToRoute('auth.web.login.create');
    post(route('battle-tower.web.runs.climb'))->assertRedirectToRoute('auth.web.login.create');
    post(route('battle-tower.web.runs.reorder'))->assertRedirectToRoute('auth.web.login.create');
    delete(route('battle-tower.web.runs.destroy'))->assertRedirectToRoute('auth.web.login.create');
});

it('starts a run with the team in sending-out order', function () {
    $user       = User::factory()->create();
    $pokemonIds = Pokemon::factory()->for($user)->withActiveMoves()->count(6)->create()->pluck('id')->reverse()->values()->all();

    actingAs($user)
        ->post(route('battle-tower.web.runs.store'), ['pokemonIds' => $pokemonIds])
        ->assertRedirectToRoute('battle-tower.web.index');

    expect(TowerRun::query()->sole()->team->pokemonIds())->toBe($pokemonIds);
});

it('validates the team to start a run', function (Closure $pokemonIds, string $errorKey) {
    $user    = User::factory()->create();
    $pokemon = Pokemon::factory()->for($user)->count(6)->create();

    actingAs($user)
        ->post(route('battle-tower.web.runs.store'), ['pokemonIds' => $pokemonIds($pokemon->modelKeys())])
        ->assertSessionHasErrors($errorKey);

    assertDatabaseCount(TowerRun::class, 0);
})->with([
    'missing'         => [fn (array $ids) => null, 'pokemonIds'],
    'five'            => [fn (array $ids) => array_slice($ids, 0, 5), 'pokemonIds'],
    'a pokemon twice' => [fn (array $ids) => [...array_slice($ids, 0, 5), $ids[0]], 'pokemonIds.5'],
]);

it('warns when a run is already active', function () {
    $user = User::factory()->create();
    $run  = TowerRun::factory()->for($user)->create();

    actingAs($user)
        ->from(route('battle-tower.web.index'))
        ->post(route('battle-tower.web.runs.store'), ['pokemonIds' => $run->team->pokemonIds()])
        ->assertRedirect(route('battle-tower.web.index'))
        ->assertInertiaFlash('toast.message', "You're already climbing the Battle Tower. Finish or quit that run first.");

    assertDatabaseCount(TowerRun::class, 1);
});

it('climbs the next floor and goes to the battle', function () {
    $user = User::factory()->create();
    $run  = TowerRun::factory()->for($user)->atFloor(4)->create();
    TowerRun::factory()->atFloor(9)->create();
    Species::factory()->withBaseMoves()->create(['is_legendary' => false, 'is_mythical' => false]);

    actingAs($user)
        ->post(route('battle-tower.web.runs.climb'))
        ->assertRedirectToRoute('battle.web.show');

    $battle = Battle::query()->sole();

    expect($battle->type)->toBe(BattleType::BATTLE_TOWER)
        ->and($battle->user_id)->toBe($user->id)
        ->and($run->fresh()?->battle_id)->toBe($battle->id);
});

it('warns when there is no active run', function (string $method, string $routeName) {
    $user = User::factory()->create();
    TowerRun::factory()->for($user)->ended()->create();

    actingAs($user)
        ->from(route('battle-tower.web.index'))
        ->{$method}(route($routeName), ['pokemonIds' => array_fill(0, 6, 'x')])
        ->assertRedirect(route('battle-tower.web.index'))
        ->assertInertiaFlash('toast.message', 'You have no Battle Tower run in progress.');
})->with([
    'climb' => ['post', 'battle-tower.web.runs.climb'],
    'quit'  => ['delete', 'battle-tower.web.runs.destroy'],
]);

it('saves a new team order', function () {
    $user     = User::factory()->create();
    $run      = TowerRun::factory()->for($user)->create();
    $newOrder = array_reverse($run->team->pokemonIds());

    actingAs($user)
        ->post(route('battle-tower.web.runs.reorder'), ['pokemonIds' => $newOrder])
        ->assertRedirectToRoute('battle-tower.web.index');

    expect($run->fresh()?->team->pokemonIds())->toBe($newOrder);
});

it('validates the new team order', function () {
    $user = User::factory()->create();
    $run  = TowerRun::factory()->for($user)->create();

    actingAs($user)
        ->post(route('battle-tower.web.runs.reorder'), ['pokemonIds' => array_slice($run->team->pokemonIds(), 0, 5)])
        ->assertSessionHasErrors('pokemonIds');
});

it('warns when reordering during the run\'s battle', function () {
    $user   = User::factory()->create();
    $battle = Battle::factory()->for($user)->create(['type' => BattleType::BATTLE_TOWER, 'status' => BattleStatus::ONGOING]);
    $run    = TowerRun::factory()->for($user)->create(['battle_id' => $battle->id]);

    actingAs($user)
        ->from(route('battle-tower.web.index'))
        ->post(route('battle-tower.web.runs.reorder'), ['pokemonIds' => array_reverse($run->team->pokemonIds())])
        ->assertRedirect(route('battle-tower.web.index'))
        ->assertInertiaFlash('toast.message', 'Finish or forfeit your Tower battle first.');
});

it('quits the active run', function () {
    $user = User::factory()->create();
    $run  = TowerRun::factory()->for($user)->atFloor(12)->create(['battle_points_earned' => 17]);

    actingAs($user)
        ->delete(route('battle-tower.web.runs.destroy'))
        ->assertRedirectToRoute('battle-tower.web.index');

    expect($run->fresh()?->status)->toBe(TowerRunStatus::ENDED)
        ->and($user->fresh()?->battle_points)->toBe(17);
});
