<?php

declare(strict_types=1);

use App\Missions\Listeners\AdvanceMissionsOnChampionDefeated;
use App\Trainers\Events\ChampionDefeated;
use Shared\Enums\MissionGoal;
use Shared\Enums\Region;
use Shared\Models\User;
use Shared\Models\UserMission;

it('advances become champion on the first win against a champion only', function (bool $isFirstWin, int $expectedProgress) {
    $user    = User::factory()->create();
    $mission = UserMission::factory()->for($user)->create(['goal' => MissionGoal::BECOME_CHAMPION, 'target' => 1]);

    new AdvanceMissionsOnChampionDefeated()->handle(new ChampionDefeated(
        userId: $user->id,
        championId: 'champion-id',
        region: Region::KANTO,
        isFirstWin: $isFirstWin,
    ));

    expect($mission->fresh()?->progress)->toBe($expectedProgress);
})->with([
    'first win' => [true, 1],
    'rematch'   => [false, 0],
]);
