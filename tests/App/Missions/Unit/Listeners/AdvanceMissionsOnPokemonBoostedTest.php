<?php

declare(strict_types=1);

use App\Missions\Listeners\AdvanceMissionsOnPokemonBoosted;
use App\Pokemon\Events\PokemonBoosted;
use Shared\Enums\MissionGoal;
use Shared\Models\User;
use Shared\Models\UserMission;

it('advances reach boost to the new boost', function () {
    $user    = User::factory()->create();
    $mission = UserMission::factory()->for($user)->create(['goal' => MissionGoal::REACH_BOOST, 'target' => 50]);

    new AdvanceMissionsOnPokemonBoosted()->handle(new PokemonBoosted(
        pokemonId: 'pokemon-id',
        userId: $user->id,
        boostBefore: 14,
        boostAfter: 16,
    ));

    expect($mission->fresh()?->progress)->toBe(16);
});
