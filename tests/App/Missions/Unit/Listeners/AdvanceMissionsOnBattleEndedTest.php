<?php

declare(strict_types=1);

use App\Battle\Events\BattleEnded;
use App\Missions\Listeners\AdvanceMissionsOnBattleEnded;
use Shared\Enums\BattleStatus;
use Shared\Enums\BattleType;
use Shared\Enums\MissionGoal;
use Shared\Models\User;
use Shared\Models\UserMission;

it('advances battle wins, and wild wins for a wild battle', function (BattleType $type, BattleStatus $status, int $expectedWildWins) {
    $user       = User::factory()->create();
    $battleWins = UserMission::factory()->for($user)->create(['goal' => MissionGoal::WIN_BATTLES, 'target' => 5]);
    $wildWins   = UserMission::factory()->for($user)->create(['goal' => MissionGoal::WIN_WILD_BATTLES, 'target' => 5]);

    new AdvanceMissionsOnBattleEnded()->handle(new BattleEnded(
        battleId: 'battle-id',
        userId: $user->id,
        type: $type,
        status: $status,
        isWin: true,
    ));

    expect($battleWins->fresh()?->progress)->toBe(1)
        ->and($wildWins->fresh()?->progress)->toBe($expectedWildWins);
})->with([
    'wild win'    => [BattleType::WILD, BattleStatus::WON, 1],
    'wild catch'  => [BattleType::WILD, BattleStatus::CAUGHT, 1],
    'trainer win' => [BattleType::TRAINER, BattleStatus::WON, 0],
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
