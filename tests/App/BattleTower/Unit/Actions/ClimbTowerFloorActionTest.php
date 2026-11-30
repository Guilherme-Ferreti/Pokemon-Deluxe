<?php

declare(strict_types=1);

use App\Battle\Exceptions\BattleAlreadyInProgressException;
use App\BattleTower\Actions\ClimbTowerFloorAction;
use App\BattleTower\Exceptions\TowerRunNotActiveException;
use Shared\Enums\BattleStatus;
use Shared\Enums\BattleType;
use Shared\Models\Battle;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\TowerRun;
use Shared\Models\User;
use Shared\ValueObjects\TowerTeamMember;

use function Pest\Laravel\assertDatabaseCount;

it('battles a rolled team at the floor\'s level, boost and size with the frozen team', function () {
    $user    = User::factory()->create();
    $pokemon = Pokemon::factory()->for($user)->withActiveMoves()->count(6)->create(['level' => 40]);
    $run     = TowerRun::factory()->for($user)->withTeam($pokemon)->atFloor(550)->create();
    Species::factory()->withBaseMoves()->create(['is_legendary' => false, 'is_mythical' => false]);

    $pokemon[0]->update(['level' => 41]);

    $battle = new ClimbTowerFloorAction()->handle($run);

    expect($battle->type)->toBe(BattleType::BATTLE_TOWER)
        ->and($battle->state->healsAfter)->toBeFalse()
        ->and($battle->state->trainerId)->toBeNull()
        ->and($battle->state->trainerName)->toStartWith('Tower Trainer ')
        ->and($battle->state->trainerPayout)->toBe(0)
        ->and($battle->state->opponentSide->combatants)->toHaveCount(3)
        ->and($battle->state->opponentSide->combatants[0]->level)->toBe(100)
        ->and($battle->state->opponentSide->combatants[0]->boost)->toBe(50)
        ->and($battle->state->playerSide->combatants[0]->pokemonId)->toBe($pokemon[0]->id)
        ->and($battle->state->playerSide->combatants[0]->level)->toBe(40)
        ->and($run->fresh()?->battle_id)->toBe($battle->id);
});

it('sends 6 pokemon on a checkpoint floor', function () {
    $user = User::factory()->create();
    $run  = TowerRun::factory()->for($user)->atFloor(10)->create();
    Species::factory()->withBaseMoves()->create(['is_legendary' => false, 'is_mythical' => false]);

    expect(new ClimbTowerFloorAction()->handle($run)->state->opponentSide->combatants)->toHaveCount(6);
});

it('starts at the hp stored in the run with the first pokemon that has hp left', function () {
    $user = User::factory()->create();
    $run  = TowerRun::factory()->for($user)->create();
    Species::factory()->withBaseMoves()->create(['is_legendary' => false, 'is_mythical' => false]);

    $members = $run->team->members;
    $run->update(['team' => $run->team->mapMembers(fn (TowerTeamMember $member) => match ($member->pokemonId) {
        $members[0]->pokemonId => $member->withCurrentHp(0),
        $members[1]->pokemonId => $member->withCurrentHp(12),
        default                => $member,
    })]);

    $playerSide = new ClimbTowerFloorAction()->handle($run)->state->playerSide;

    expect($playerSide->activeIndex)->toBe(1)
        ->and($playerSide->combatants[0]->currentHp)->toBe(0)
        ->and($playerSide->combatants[0]->hasEnteredField)->toBeFalse()
        ->and($playerSide->combatants[1]->currentHp)->toBe(12)
        ->and($playerSide->combatants[1]->hasEnteredField)->toBeTrue();
});

it('leaves legendaries and mythicals out on floor 50', function () {
    $user    = User::factory()->create();
    $run     = TowerRun::factory()->for($user)->atFloor(50)->create();
    $regular = Species::factory()->withBaseMoves()->create(['is_legendary' => false, 'is_mythical' => false]);
    Species::factory()->withBaseMoves()->count(5)->create(['is_legendary' => true, 'is_mythical' => false]);
    Species::factory()->withBaseMoves()->count(5)->create(['is_legendary' => false, 'is_mythical' => true]);

    $opponentSpeciesIds = array_map(fn ($combatant) => $combatant->speciesId, new ClimbTowerFloorAction()->handle($run)->state->opponentSide->combatants);

    expect(array_unique($opponentSpeciesIds))->toBe([$regular->id]);
});

it('lets legendaries in after floor 50', function () {
    $user      = User::factory()->create();
    $run       = TowerRun::factory()->for($user)->atFloor(51)->create();
    $legendary = Species::factory()->withBaseMoves()->create(['is_legendary' => true, 'is_mythical' => false]);

    $opponentSpeciesIds = array_map(fn ($combatant) => $combatant->speciesId, new ClimbTowerFloorAction()->handle($run)->state->opponentSide->combatants);

    expect(array_unique($opponentSpeciesIds))->toBe([$legendary->id]);
});

it('refuses to climb during another battle', function () {
    $user = User::factory()->create();
    $run  = TowerRun::factory()->for($user)->create();
    Species::factory()->withBaseMoves()->create(['is_legendary' => false, 'is_mythical' => false]);
    Battle::factory()->for($user)->create(['status' => BattleStatus::ONGOING]);

    try {
        new ClimbTowerFloorAction()->handle($run);
    } finally {
        assertDatabaseCount(Battle::class, 1);
    }
})->throws(BattleAlreadyInProgressException::class);

it('refuses a run that has ended', function () {
    $run = TowerRun::factory()->ended()->create();

    new ClimbTowerFloorAction()->handle($run);
})->throws(TowerRunNotActiveException::class);
