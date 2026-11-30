<?php

declare(strict_types=1);

namespace App\Missions\Mechanics;

use Shared\Enums\Area;
use Shared\Enums\MissionGoal;
use Shared\Enums\PokemonType;
use Shared\Models\UserMission;

/**
 * @phpstan-type MissionContext array{types?: list<PokemonType>, area?: Area|null, level?: int, isShiny?: bool, isLegendary?: bool}
 */
final class MissionGoalChecker
{
    /**
     * @param  MissionContext  $context
     */
    public function matches(UserMission $mission, MissionGoal $goal, array $context): bool
    {
        return $mission->goal === $goal
            && $this->fitsGoal($goal, $context)
            && $this->fitsTypeParameter($mission, $context)
            && $this->fitsAreaParameter($mission, $context)
            && $this->fitsLevelParameter($mission, $context);
    }

    /**
     * @param  MissionContext  $context
     */
    private function fitsGoal(MissionGoal $goal, array $context): bool
    {
        return match ($goal) {
            MissionGoal::CATCH_SHINY     => $context['isShiny'] ?? false,
            MissionGoal::CATCH_LEGENDARY => $context['isLegendary'] ?? false,
            default                      => true,
        };
    }

    /**
     * @param  MissionContext  $context
     */
    private function fitsTypeParameter(UserMission $mission, array $context): bool
    {
        if (! isset($mission->goal_parameters['type'])) {
            return true;
        }

        $types = array_map(fn (PokemonType $type): string => $type->value, $context['types'] ?? []);

        return in_array($mission->goal_parameters['type'], $types, true);
    }

    /**
     * @param  MissionContext  $context
     */
    private function fitsAreaParameter(UserMission $mission, array $context): bool
    {
        if (! isset($mission->goal_parameters['area'])) {
            return true;
        }

        return ($context['area'] ?? null)?->value === $mission->goal_parameters['area'];
    }

    /**
     * @param  MissionContext  $context
     */
    private function fitsLevelParameter(UserMission $mission, array $context): bool
    {
        if (! isset($mission->goal_parameters['level'])) {
            return true;
        }

        return ($context['level'] ?? 0) >= (int) $mission->goal_parameters['level'];
    }
}
