<?php

declare(strict_types=1);

use App\Missions\Mechanics\MissionGoalChecker;
use Shared\Enums\Area;
use Shared\Enums\MissionGoal;
use Shared\Enums\PokemonType;
use Shared\Models\UserMission;

it('matches a mission whose goal and parameters fit the context', function (MissionGoal $goal, array $goalParameters, array $context) {
    $mission = new UserMission(['goal' => $goal, 'goal_parameters' => $goalParameters]);

    expect(new MissionGoalChecker()->matches($mission, $goal, $context))->toBeTrue();
})->with([
    'no parameters'          => [MissionGoal::CATCH_POKEMON, [], []],
    'one of the types'       => [MissionGoal::CATCH_POKEMON_OF_TYPE, ['type' => 'water'], ['types' => [PokemonType::GRASS, PokemonType::WATER]]],
    'the same area'          => [MissionGoal::CATCH_POKEMON_IN_AREA, ['area' => Area::cases()[0]->value], ['area' => Area::cases()[0]]],
    'level at the target'    => [MissionGoal::CATCH_POKEMON_AT_LEVEL, ['level' => 50], ['level' => 50]],
    'level above the target' => [MissionGoal::CATCH_POKEMON_AT_LEVEL, ['level' => 50], ['level' => 51]],
    'shiny'                  => [MissionGoal::CATCH_SHINY, [], ['isShiny' => true]],
    'legendary or mythical'  => [MissionGoal::CATCH_LEGENDARY, [], ['isLegendary' => true]],
]);

it('does not match a mission whose goal or parameters do not fit the context', function (MissionGoal $missionGoal, MissionGoal $goal, array $goalParameters, array $context) {
    $mission = new UserMission(['goal' => $missionGoal, 'goal_parameters' => $goalParameters]);

    expect(new MissionGoalChecker()->matches($mission, $goal, $context))->toBeFalse();
})->with([
    'another goal'           => [MissionGoal::CATCH_POKEMON, MissionGoal::HATCH_EGGS, [], []],
    'none of the types'      => [MissionGoal::CATCH_POKEMON_OF_TYPE, MissionGoal::CATCH_POKEMON_OF_TYPE, ['type' => 'water'], ['types' => [PokemonType::FIRE]]],
    'another area'           => [MissionGoal::CATCH_POKEMON_IN_AREA, MissionGoal::CATCH_POKEMON_IN_AREA, ['area' => Area::cases()[0]->value], ['area' => Area::cases()[1]]],
    'no area'                => [MissionGoal::CATCH_POKEMON_IN_AREA, MissionGoal::CATCH_POKEMON_IN_AREA, ['area' => Area::cases()[0]->value], ['area' => null]],
    'level below the target' => [MissionGoal::CATCH_POKEMON_AT_LEVEL, MissionGoal::CATCH_POKEMON_AT_LEVEL, ['level' => 50], ['level' => 49]],
    'not shiny'              => [MissionGoal::CATCH_SHINY, MissionGoal::CATCH_SHINY, [], ['isShiny' => false]],
    'not legendary'          => [MissionGoal::CATCH_LEGENDARY, MissionGoal::CATCH_LEGENDARY, [], ['isLegendary' => false]],
]);
