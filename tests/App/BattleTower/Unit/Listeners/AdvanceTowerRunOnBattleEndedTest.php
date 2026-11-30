<?php

declare(strict_types=1);

use App\Battle\Actions\EndBattleAction;
use App\Battle\Events\BattleEnded;
use App\BattleTower\Actions\ClimbTowerFloorAction;
use App\BattleTower\Listeners\AdvanceTowerRunOnBattleEnded;
use Shared\Enums\BattleStatus;
use Shared\Enums\BattleType;
use Shared\Enums\TowerRunStatus;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\TowerRun;
use Shared\Models\User;
use Shared\ValueObjects\ExperienceGain;
use Shared\ValueObjects\TowerTeamMember;

beforeEach(function () {
    Species::factory()->withBaseMoves()->create(['is_legendary' => false, 'is_mythical' => false]);

    $this->user    = User::factory()->create(['best_tower_floor' => 5, 'battle_points' => 100]);
    $this->pokemon = Pokemon::factory()->for($this->user)->withActiveMoves()->count(6)->create(['level' => 40, 'experience' => 0]);

    $this->endFloor = function (TowerRun $run, BattleStatus $status, int $hpLeft, int $earnedExperience): BattleEnded {
        $battle = new ClimbTowerFloorAction()->handle($run);
        $state  = $battle->state;

        $battle->update([
            'status' => $status,
            'state'  => $state
                ->withPlayerSide($state->playerSide->withActiveCombatant($state->playerSide->activeCombatant()->withCurrentHp($hpLeft)))
                ->withExperienceGains([new ExperienceGain($state->playerSide->activeIndex, $earnedExperience, 40, 40, isFromExperienceShare: false, isAtMaxLevel: false)]),
        ]);

        return new BattleEnded($battle->id, $this->user->id, BattleType::BATTLE_TOWER, $status, isWin: $status === BattleStatus::WON);
    };
});

it('climbs a floor after a win, keeping the damage and saving the XP for later', function () {
    $run = TowerRun::factory()->for($this->user)->withTeam($this->pokemon)->atFloor(38)->create(['battle_points_earned' => 40]);

    new AdvanceTowerRunOnBattleEnded()->handle(($this->endFloor)($run, BattleStatus::WON, hpLeft: 30, earnedExperience: 500));

    $run = $run->fresh();

    expect($run?->status)->toBe(TowerRunStatus::ACTIVE)
        ->and($run?->floor)->toBe(39)
        ->and($run?->battle_points_earned)->toBe(41)
        ->and($run?->team->members[0]->currentHp)->toBe(30)
        ->and($run?->team->members[0]->savedExperience)->toBe(500)
        ->and($run?->team->members[1]->savedExperience)->toBe(0)
        ->and($this->pokemon[0]->fresh()?->experience)->toBe(0)
        ->and($this->user->fresh()?->battle_points)->toBe(100);
});

it('carries the damage into the next floor', function () {
    $run = TowerRun::factory()->for($this->user)->withTeam($this->pokemon)->atFloor(3)->create();

    new AdvanceTowerRunOnBattleEnded()->handle(($this->endFloor)($run, BattleStatus::WON, hpLeft: 30, earnedExperience: 100));

    expect(new ClimbTowerFloorAction()->handle($run->fresh())->state->playerSide->combatants[0]->currentHp)->toBe(30);
});

it('heals the whole team and adds the checkpoint bonus after a checkpoint floor', function () {
    $run = TowerRun::factory()->for($this->user)->withTeam($this->pokemon)->atFloor(10)->create();

    new AdvanceTowerRunOnBattleEnded()->handle(($this->endFloor)($run, BattleStatus::WON, hpLeft: 1, earnedExperience: 100));

    $run = $run->fresh();

    expect($run?->floor)->toBe(11)
        ->and($run?->battle_points_earned)->toBe(6)
        ->and(array_map(fn (TowerTeamMember $member) => $member->currentHp === $member->maxHp, $run?->team->members ?? []))->each->toBeTrue();
});

it('ends the run after a loss or a run, paying the saved XP with the lost floor\'s and keeping the points', function (BattleStatus $status) {
    $run = TowerRun::factory()->for($this->user)->withTeam($this->pokemon)->atFloor(38)->create(['battle_points_earned' => 40]);
    $run->update(['team' => $run->team->mapMembers(fn (TowerTeamMember $member) => $member->withExperienceSaved(300))]);

    new AdvanceTowerRunOnBattleEnded()->handle(($this->endFloor)($run, $status, hpLeft: 0, earnedExperience: 200));

    expect($run->fresh()?->status)->toBe(TowerRunStatus::ENDED)
        ->and($run->fresh()?->team->members[0]->savedExperience)->toBe(500)
        ->and($this->pokemon[0]->fresh()?->experience)->toBe(500)
        ->and($this->pokemon[1]->fresh()?->experience)->toBe(300)
        ->and($this->user->fresh()?->battle_points)->toBe(140)
        ->and($this->user->fresh()?->best_tower_floor)->toBe(37);
})->with([
    'loss' => [BattleStatus::LOST],
    'run'  => [BattleStatus::FORFEITED],
]);

it('keeps a higher best floor from an earlier run', function () {
    $this->user->best_tower_floor = 90;
    $this->user->save();
    $run = TowerRun::factory()->for($this->user)->withTeam($this->pokemon)->atFloor(38)->create();

    new AdvanceTowerRunOnBattleEnded()->handle(($this->endFloor)($run, BattleStatus::LOST, hpLeft: 0, earnedExperience: 0));

    expect($this->user->fresh()?->best_tower_floor)->toBe(90);
});

it('ends the run after winning the top floor', function () {
    $run = TowerRun::factory()->for($this->user)->withTeam($this->pokemon)->atFloor(1000)->create();

    new AdvanceTowerRunOnBattleEnded()->handle(($this->endFloor)($run, BattleStatus::WON, hpLeft: 10, earnedExperience: 0));

    expect($run->fresh()?->status)->toBe(TowerRunStatus::ENDED)
        ->and($this->user->fresh()?->best_tower_floor)->toBe(1000);
});

it('ends the run when the player runs from a Tower battle', function () {
    $run    = TowerRun::factory()->for($this->user)->withTeam($this->pokemon)->atFloor(4)->create();
    $battle = new ClimbTowerFloorAction()->handle($run);

    new EndBattleAction()->handle($battle, BattleStatus::FORFEITED);

    expect($run->fresh()?->status)->toBe(TowerRunStatus::ENDED)
        ->and($this->user->fresh()?->best_tower_floor)->toBe(5);
});
