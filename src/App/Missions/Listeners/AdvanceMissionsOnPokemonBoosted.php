<?php

declare(strict_types=1);

namespace App\Missions\Listeners;

use App\Missions\Actions\AdvanceMissionsAction;
use App\Pokemon\Events\PokemonBoosted;
use Shared\Enums\MissionGoal;
use Shared\Models\User;

final class AdvanceMissionsOnPokemonBoosted
{
    public function handle(PokemonBoosted $event): void
    {
        $user = User::query()->findOrFail($event->userId);

        new AdvanceMissionsAction()->handle($user, MissionGoal::REACH_BOOST, amount: $event->boostAfter);
    }
}
