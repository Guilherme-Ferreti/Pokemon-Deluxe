<?php

declare(strict_types=1);

use App\Battle\Events\BattleEnded;
use App\Missions\Listeners\AdvanceMissionsOnBattleEnded;
use Shared\Enums\BattleStatus;
use Shared\Enums\BattleType;
use Shared\Enums\MissionGoal;
use Shared\Models\User;
use Shared\Models\UserMission;

it('advances battle wins, and wild or trainer wins for that kind of battle', function (BattleType $type, BattleStatus $status, int $expectedWildWins, int $expectedTrainerWins) {
    $user        = User::factory()->create();
    $battleWins  = UserMission::factory()->for($user)->create(['goal' => MissionGoal::WIN_BATTLES, 'target' => 5]);
    $wildWins    = UserMission::factory()->for($user)->create(['goal' => MissionGoal::WIN_WILD_BATTLES, 'target' => 5]);
    $trainerWins = UserMission::factory()->for($user)->create(['goal' => MissionGoal::WIN_TRAINER_BATTLES, 'target' => 5]);

    new AdvanceMissionsOnBattleEnded()->handle(new BattleEnded(
        battleId: 'battle-id',
        userId: $user->id,
        type: $type,
        status: $status,
        isWin: true,
    ));

    expect($battleWins->fresh()?->progress)->toBe(1)
        ->and($wildWins->fresh()?->progress)->toBe($expectedWildWins)
        ->and($trainerWins->fresh()?->progress)->toBe($expectedTrainerWins);
})->with([
    'wild win'    => [BattleType::WILD, BattleStatus::WON, 1, 0],
    'wild catch'  => [BattleType::WILD, BattleStatus::CAUGHT, 1, 0],
    'trainer win' => [BattleType::TRAINER, BattleStatus::WON, 0, 1],
    'gym win'     => [BattleType::GYM, BattleStatus::WON, 0, 0],
]);

it('advances nothing for a loss or a run', function (BattleStatus $status) {
    $user       = User::factory()->create();
    $battleWins = UserMission::factory()->for($user)->create(['goal' => MissionGoal::WIN_BATTLES, 'target' => 5]);
    $wildWins   = UserMission::factory()->for($user)->create(['goal' => MissionGoal::WIN_WILD_BATTLES, 'target' => 5]);

    new AdvanceMissionsOnBattleEnded()->handle(new BattleEnded(
        battleId: 'battle-id',
        userId: $user->id,
        type: BattleType::WILD,
        status: $status,
        isWin: false,
    ));

    expect($battleWins->fresh()?->progress)->toBe(0)
        ->and($wildWins->fresh()?->progress)->toBe(0);
})->with([BattleStatus::LOST, BattleStatus::FORFEITED]);
