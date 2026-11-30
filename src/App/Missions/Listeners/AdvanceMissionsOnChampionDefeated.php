<?php

declare(strict_types=1);

namespace App\Missions\Listeners;

use App\Missions\Actions\AdvanceMissionsAction;
use App\Trainers\Events\ChampionDefeated;
use Shared\Enums\MissionGoal;
use Shared\Models\User;

final class AdvanceMissionsOnChampionDefeated
{
    public function handle(ChampionDefeated $event): void
    {
        if (! $event->isFirstWin) {
            return;
        }

        $user = User::query()->findOrFail($event->userId);

        new AdvanceMissionsAction()->handle($user, MissionGoal::BECOME_CHAMPION);
    }
}
