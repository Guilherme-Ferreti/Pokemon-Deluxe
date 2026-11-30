<?php

declare(strict_types=1);

namespace App\Missions\Listeners;

use App\Missions\Actions\AdvanceMissionsAction;
use App\Pokemon\Events\PokemonLevelledUp;
use Shared\Enums\MissionGoal;
use Shared\Models\User;

final class AdvanceMissionsOnPokemonLevelledUp
{
    public function handle(PokemonLevelledUp $event): void
    {
        $user = User::query()->findOrFail($event->userId);

        new AdvanceMissionsAction()->handle($user, MissionGoal::REACH_LEVEL, amount: $event->levelAfter);
    }
}
