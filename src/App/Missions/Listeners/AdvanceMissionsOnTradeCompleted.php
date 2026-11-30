<?php

declare(strict_types=1);

namespace App\Missions\Listeners;

use App\Missions\Actions\AdvanceMissionsAction;
use App\Trading\Events\TradeCompleted;
use Shared\Enums\MissionGoal;
use Shared\Models\User;

final class AdvanceMissionsOnTradeCompleted
{
    public function handle(TradeCompleted $event): void
    {
        $advanceMissions = new AdvanceMissionsAction;

        foreach (User::query()->whereKey([$event->sellerId, $event->offererId])->get() as $user) {
            $advanceMissions->handle($user, MissionGoal::MAKE_TRADES);
        }
    }
}
