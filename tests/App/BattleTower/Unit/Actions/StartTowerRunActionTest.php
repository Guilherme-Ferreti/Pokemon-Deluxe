<?php

declare(strict_types=1);

use App\BattleTower\Actions\StartTowerRunAction;
use App\BattleTower\Exceptions\TowerRunAlreadyActiveException;
use App\Pokemon\Exceptions\PokemonOnTradeHoldException;
use Shared\Enums\TowerRunStatus;
use Shared\Models\Pokemon;
use Shared\Models\TowerRun;
use Shared\Models\User;

use function Pest\Laravel\assertDatabaseCount;

it('starts a run on floor 1 with frozen copies of 6 pokemon in the given order', function () {
    $user       = User::factory()->create();
    $party      = Pokemon::factory()->for($user)->inParty()->withActiveMoves()->count(3)->sequence(['party_position' => 1], ['party_position' => 2], ['party_position' => 3])->create();
    $boxed      = Pokemon::factory()->for($user)->inBox()->withActiveMoves()->count(3)->create();
    $orderedIds = [$boxed[2]->id, $party[0]->id, $boxed[0]->id, $party[2]->id, $boxed[1]->id, $party[1]->id];
    $leader     = $boxed[2]->load('species', 'activeMoves');

    $run = new StartTowerRunAction()->handle($user, $orderedIds);

    assertDatabaseCount(TowerRun::class, 1);

    expect($run->status)->toBe(TowerRunStatus::ACTIVE)
        ->and($run->floor)->toBe(1)
        ->and($run->battle_points_earned)->toBe(0)
        ->and($run->team->pokemonIds())->toBe($orderedIds)
        ->and($run->team->members[0]->level)->toBe($leader->level)
        ->and($run->team->members[0]->boost)->toBe($leader->boost)
        ->and($run->team->members[0]->moveIds)->toBe($leader->activeMoves->modelKeys())
        ->and($run->team->members[0]->maxHp)->toBe($leader->getStats()->hp)
        ->and($run->team->members[0]->currentHp)->toBe($leader->getStats()->hp)
        ->and($run->team->members[0]->savedExperience)->toBe(0);
});

it('refuses a team that is not 6 different pokemon of the player', function (Closure $pokemonIds) {
    $user    = User::factory()->create();
    $pokemon = Pokemon::factory()->for($user)->withActiveMoves()->count(6)->create();
    $other   = Pokemon::factory()->withActiveMoves()->create();

    try {
        new StartTowerRunAction()->handle($user, $pokemonIds($pokemon->modelKeys(), $other->id));
    } finally {
        assertDatabaseCount(TowerRun::class, 0);
    }
})->with([
    'five'              => [fn (array $ids, string $otherId) => array_slice($ids, 0, 5)],
    'a pokemon twice'   => [fn (array $ids, string $otherId) => [...array_slice($ids, 0, 5), $ids[0]]],
    'another player\'s' => [fn (array $ids, string $otherId) => [...array_slice($ids, 0, 5), $otherId]],
])->throws(InvalidArgumentException::class);

it('refuses a second active run', function () {
    $user    = User::factory()->create();
    $pokemon = Pokemon::factory()->for($user)->withActiveMoves()->count(6)->create();
    $run     = TowerRun::factory()->for($user)->withTeam($pokemon)->create();

    try {
        new StartTowerRunAction()->handle($user, $run->team->pokemonIds());
    } finally {
        assertDatabaseCount(TowerRun::class, 1);
    }
})->throws(TowerRunAlreadyActiveException::class);

it('refuses a team with a pokemon on trade hold', function () {
    $user    = User::factory()->create();
    $pokemon = Pokemon::factory()->for($user)->withActiveMoves()->count(5)->create();
    $held    = Pokemon::factory()->for($user)->withActiveMoves()->onTradeHold()->create();

    try {
        new StartTowerRunAction()->handle($user, [...$pokemon->modelKeys(), $held->id]);
    } finally {
        assertDatabaseCount(TowerRun::class, 0);
    }
})->throws(PokemonOnTradeHoldException::class);
