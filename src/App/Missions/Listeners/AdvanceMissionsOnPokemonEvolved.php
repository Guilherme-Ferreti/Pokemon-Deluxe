<?php

declare(strict_types=1);

namespace App\Missions\Listeners;

use App\Missions\Actions\AdvanceMissionsAction;
use App\Pokemon\Events\PokemonEvolved;
use Shared\Enums\MissionGoal;
use Shared\Models\User;

final class AdvanceMissionsOnPokemonEvolved
{
    public function handle(PokemonEvolved $event): void
    {
        $user = User::query()->findOrFail($event->userId);

        new AdvanceMissionsAction()->handle($user, MissionGoal::EVOLVE_POKEMON);

        if ($event->isMega) {
            new AdvanceMissionsAction()->handle($user, MissionGoal::MEGA_EVOLVE);
        }
    }
}
