<?php

declare(strict_types=1);

namespace App\Missions\Listeners;

use App\Battle\Events\BattleEnded;
use App\Missions\Actions\AdvanceMissionsAction;
use Shared\Enums\BattleType;
use Shared\Enums\MissionGoal;
use Shared\Models\User;

final class AdvanceMissionsOnBattleEnded
{
    public function handle(BattleEnded $event): void
    {
        if (! $event->isWin) {
            return;
        }

        $user = User::query()->findOrFail($event->userId);

        new AdvanceMissionsAction()->handle($user, MissionGoal::WIN_BATTLES);

        if ($event->type === BattleType::WILD) {
            new AdvanceMissionsAction()->handle($user, MissionGoal::WIN_WILD_BATTLES);
        }

        if ($event->type === BattleType::TRAINER) {
            new AdvanceMissionsAction()->handle($user, MissionGoal::WIN_TRAINER_BATTLES);
        }
    }
}
