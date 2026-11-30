<?php

declare(strict_types=1);

namespace App\Missions\Listeners;

use App\Missions\Actions\AdvanceMissionsAction;
use App\Pokemon\Events\TmTaught;
use Shared\Enums\MissionGoal;
use Shared\Models\User;

final class AdvanceMissionsOnTmTaught
{
    public function handle(TmTaught $event): void
    {
        $user = User::query()->findOrFail($event->userId);

        new AdvanceMissionsAction()->handle($user, MissionGoal::TEACH_TMS);
    }
}
