<?php

declare(strict_types=1);

namespace App\Missions\Listeners;

use App\Economy\Events\MoneySpent;
use App\Missions\Actions\AdvanceMissionsAction;
use Shared\Enums\MissionGoal;
use Shared\Models\User;

final class AdvanceMissionsOnMoneySpent
{
    public function handle(MoneySpent $event): void
    {
        $user = User::query()->findOrFail($event->userId);

        new AdvanceMissionsAction()->handle($user, MissionGoal::SPEND_MONEY, amount: $event->amount);
    }
}
