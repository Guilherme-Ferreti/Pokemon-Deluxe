<?php

declare(strict_types=1);

use App\Missions\Listeners\AdvanceMissionsOnTmTaught;
use App\Pokemon\Events\TmTaught;
use Shared\Enums\MissionGoal;
use Shared\Models\User;
use Shared\Models\UserMission;

it('advances teach tms by one', function () {
    $user    = User::factory()->create();
    $mission = UserMission::factory()->for($user)->create(['goal' => MissionGoal::TEACH_TMS, 'target' => 3]);

    new AdvanceMissionsOnTmTaught()->handle(new TmTaught(
        pokemonId: 'pokemon-id',
        userId: $user->id,
        moveId: 'move-id',
    ));

    expect($mission->fresh()?->progress)->toBe(1);
});
