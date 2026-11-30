<?php

declare(strict_types=1);

use App\Missions\Listeners\AdvanceMissionsOnPokemonCaught;
use App\Pokemon\Events\PokemonCaught;
use Shared\Enums\Area;
use Shared\Enums\CatchSource;
use Shared\Enums\MissionGoal;
use Shared\Enums\PokemonType;
use Shared\Models\User;
use Shared\Models\UserMission;

it('advances the catch goals that fit a wild catch', function () {
    $user         = User::factory()->create();
    $catchAny     = UserMission::factory()->for($user)->create(['goal' => MissionGoal::CATCH_POKEMON, 'target' => 5]);
    $catchWater   = UserMission::factory()->for($user)->create(['goal' => MissionGoal::CATCH_POKEMON_OF_TYPE, 'goal_parameters' => ['type' => 'water'], 'target' => 5]);
    $catchFire    = UserMission::factory()->for($user)->create(['goal' => MissionGoal::CATCH_POKEMON_OF_TYPE, 'goal_parameters' => ['type' => 'fire'], 'target' => 5]);
    $catchInArea  = UserMission::factory()->for($user)->create(['goal' => MissionGoal::CATCH_POKEMON_IN_AREA, 'goal_parameters' => ['area' => Area::cases()[0]->value], 'target' => 5]);
    $catchAtLevel = UserMission::factory()->for($user)->create(['goal' => MissionGoal::CATCH_POKEMON_AT_LEVEL, 'goal_parameters' => ['level' => 50], 'target' => 1]);
    $catchShiny   = UserMission::factory()->for($user)->create(['goal' => MissionGoal::CATCH_SHINY, 'target' => 1]);
    $catchLegend  = UserMission::factory()->for($user)->create(['goal' => MissionGoal::CATCH_LEGENDARY, 'target' => 1]);
    $hatchEggs    = UserMission::factory()->for($user)->create(['goal' => MissionGoal::HATCH_EGGS, 'target' => 2]);

    new AdvanceMissionsOnPokemonCaught()->handle(new PokemonCaught(
        pokemonId: 'pokemon-id',
        userId: $user->id,
        source: CatchSource::WILD,
        speciesId: 'species-id',
        types: [PokemonType::WATER, PokemonType::GROUND],
        area: Area::cases()[0],
        level: 55,
        isShiny: true,
        isLegendary: false,
    ));

    expect($catchAny->fresh()?->progress)->toBe(1)
        ->and($catchWater->fresh()?->progress)->toBe(1)
        ->and($catchFire->fresh()?->progress)->toBe(0)
        ->and($catchInArea->fresh()?->progress)->toBe(1)
        ->and($catchAtLevel->fresh()?->isCompleted())->toBeTrue()
        ->and($catchShiny->fresh()?->isCompleted())->toBeTrue()
        ->and($catchLegend->fresh()?->progress)->toBe(0)
        ->and($hatchEggs->fresh()?->progress)->toBe(0);
});

it('advances hatch eggs, not the catch goals, for an egg catch', function () {
    $user      = User::factory()->create();
    $catchAny  = UserMission::factory()->for($user)->create(['goal' => MissionGoal::CATCH_POKEMON, 'target' => 5]);
    $hatchEggs = UserMission::factory()->for($user)->create(['goal' => MissionGoal::HATCH_EGGS, 'target' => 2]);

    new AdvanceMissionsOnPokemonCaught()->handle(new PokemonCaught(
        pokemonId: 'pokemon-id',
        userId: $user->id,
        source: CatchSource::EGG,
        speciesId: 'species-id',
        types: [PokemonType::WATER],
        area: null,
        level: 1,
        isShiny: true,
        isLegendary: false,
    ));

    expect($catchAny->fresh()?->progress)->toBe(0)
        ->and($hatchEggs->fresh()?->progress)->toBe(1);
});
