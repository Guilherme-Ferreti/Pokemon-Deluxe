<?php

declare(strict_types=1);

use App\Missions\Listeners\AdvanceMissionsOnPokemonEvolved;
use App\Pokemon\Events\PokemonEvolved;
use Shared\Enums\MissionGoal;
use Shared\Models\User;
use Shared\Models\UserMission;

it('advances evolutions, and mega evolutions for a mega evolution', function (bool $isMega, int $expectedMegaEvolutions) {
    $user           = User::factory()->create();
    $evolutions     = UserMission::factory()->for($user)->create(['goal' => MissionGoal::EVOLVE_POKEMON, 'target' => 2]);
    $megaEvolutions = UserMission::factory()->for($user)->create(['goal' => MissionGoal::MEGA_EVOLVE, 'target' => 1]);

    new AdvanceMissionsOnPokemonEvolved()->handle(new PokemonEvolved(
        pokemonId: 'pokemon-id',
        userId: $user->id,
        fromSpeciesId: 'from-species-id',
        intoSpeciesId: 'into-species-id',
        isMega: $isMega,
    ));

    expect($evolutions->fresh()?->progress)->toBe(1)
        ->and($megaEvolutions->fresh()?->progress)->toBe($expectedMegaEvolutions);
})->with([
    'evolution'      => [false, 0],
    'mega evolution' => [true, 1],
]);
