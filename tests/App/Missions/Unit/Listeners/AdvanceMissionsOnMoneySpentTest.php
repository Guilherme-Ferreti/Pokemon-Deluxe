<?php

declare(strict_types=1);

use App\Economy\Events\MoneySpent;
use App\Missions\Listeners\AdvanceMissionsOnMoneySpent;
use Shared\Enums\MissionGoal;
use Shared\Models\User;
use Shared\Models\UserMission;

it('advances spend money by the amount spent', function () {
    $user    = User::factory()->create();
    $mission = UserMission::factory()->for($user)->create(['goal' => MissionGoal::SPEND_MONEY, 'target' => 10_000]);

    new AdvanceMissionsOnMoneySpent()->handle(new MoneySpent(userId: $user->id, amount: 2_500));

    expect($mission->fresh()?->progress)->toBe(2_500);
});
