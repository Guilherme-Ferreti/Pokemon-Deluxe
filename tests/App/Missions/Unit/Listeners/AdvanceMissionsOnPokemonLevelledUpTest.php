<?php

declare(strict_types=1);

use App\Missions\Listeners\AdvanceMissionsOnPokemonLevelledUp;
use App\Pokemon\Events\PokemonLevelledUp;
use Shared\Enums\MissionGoal;
use Shared\Models\User;
use Shared\Models\UserMission;

it('advances reach level to the new level', function () {
    $user    = User::factory()->create();
    $mission = UserMission::factory()->for($user)->create(['goal' => MissionGoal::REACH_LEVEL, 'target' => 100]);

    new AdvanceMissionsOnPokemonLevelledUp()->handle(new PokemonLevelledUp(
        pokemonId: 'pokemon-id',
        userId: $user->id,
        levelBefore: 40,
        levelAfter: 42,
    ));

    expect($mission->fresh()?->progress)->toBe(42);
});
