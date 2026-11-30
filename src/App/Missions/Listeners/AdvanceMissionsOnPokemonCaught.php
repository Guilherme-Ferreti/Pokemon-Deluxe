<?php

declare(strict_types=1);

namespace App\Missions\Listeners;

use App\Missions\Actions\AdvanceMissionsAction;
use App\Pokemon\Events\PokemonCaught;
use Shared\Enums\CatchSource;
use Shared\Enums\MissionGoal;
use Shared\Models\User;

final class AdvanceMissionsOnPokemonCaught
{
    private const array WILD_CATCH_GOALS = [
        MissionGoal::CATCH_POKEMON,
        MissionGoal::CATCH_POKEMON_OF_TYPE,
        MissionGoal::CATCH_POKEMON_IN_AREA,
        MissionGoal::CATCH_SHINY,
        MissionGoal::CATCH_LEGENDARY,
        MissionGoal::CATCH_POKEMON_AT_LEVEL,
    ];

    public function handle(PokemonCaught $event): void
    {
        $user = User::query()->findOrFail($event->userId);

        if ($event->source === CatchSource::EGG) {
            new AdvanceMissionsAction()->handle($user, MissionGoal::HATCH_EGGS);

            return;
        }

        $context = [
            'types'       => $event->types,
            'area'        => $event->area,
            'level'       => $event->level,
            'isShiny'     => $event->isShiny,
            'isLegendary' => $event->isLegendary,
        ];

        foreach (self::WILD_CATCH_GOALS as $goal) {
            new AdvanceMissionsAction()->handle($user, $goal, $context);
        }
    }
}
