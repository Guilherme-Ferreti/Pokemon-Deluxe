<?php

declare(strict_types=1);

use App\BattleTower\Actions\ClimbTowerFloorAction;
use App\BattleTower\Actions\ReorderTowerTeamAction;
use App\BattleTower\Exceptions\TowerBattleOngoingException;
use Shared\Enums\BattleStatus;
use Shared\Enums\BattleType;
use Shared\Models\Battle;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\TowerRun;
use Shared\Models\User;

it('changes who starts the next floor', function () {
    $user = User::factory()->create();
    $run  = TowerRun::factory()->for($user)->create();
    Species::factory()->withBaseMoves()->create(['is_legendary' => false, 'is_mythical' => false]);

    $newOrder = array_reverse($run->team->pokemonIds());

    new ReorderTowerTeamAction()->handle($run, $newOrder);

    expect($run->fresh()?->team->pokemonIds())->toBe($newOrder)
        ->and(new ClimbTowerFloorAction()->handle($run)->state->playerSide->activeCombatant()->pokemonId)->toBe($newOrder[0]);
});

it('refuses a list that is not exactly the run\'s pokemon', function (Closure $pokemonIds) {
    $user  = User::factory()->create();
    $run   = TowerRun::factory()->for($user)->create();
    $other = Pokemon::factory()->for($user)->create();

    $originalOrder = $run->team->pokemonIds();

    try {
        new ReorderTowerTeamAction()->handle($run, $pokemonIds($originalOrder, $other->id));
    } finally {
        expect($run->fresh()?->team->pokemonIds())->toBe($originalOrder);
    }
})->with([
    'one missing'     => [fn (array $ids, string $otherId) => array_slice($ids, 0, 5)],
    'a pokemon twice' => [fn (array $ids, string $otherId) => [...array_slice($ids, 0, 5), $ids[0]]],
    'an outsider'     => [fn (array $ids, string $otherId) => [...array_slice($ids, 0, 5), $otherId]],
])->throws(InvalidArgumentException::class);

it('refuses while the run\'s battle is ongoing', function () {
    $user   = User::factory()->create();
    $battle = Battle::factory()->for($user)->create(['type' => BattleType::BATTLE_TOWER, 'status' => BattleStatus::ONGOING]);
    $run    = TowerRun::factory()->for($user)->create(['battle_id' => $battle->id]);

    new ReorderTowerTeamAction()->handle($run, array_reverse($run->team->pokemonIds()));
})->throws(TowerBattleOngoingException::class);
