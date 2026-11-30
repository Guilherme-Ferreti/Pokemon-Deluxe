<?php

declare(strict_types=1);

namespace App\Missions\Listeners;

use App\Missions\Actions\AdvanceMissionsAction;
use App\Trainers\Events\BadgeEarned;
use Shared\Enums\MissionGoal;
use Shared\Models\User;

final class AdvanceMissionsOnBadgeEarned
{
    public function handle(BadgeEarned $event): void
    {
        $user = User::query()->findOrFail($event->userId);

        new AdvanceMissionsAction()->handle($user, MissionGoal::BEAT_GYM);
        new AdvanceMissionsAction()->handle($user, MissionGoal::EARN_REGION_BADGES, amount: $event->regionBadgeCount);
    }
}
