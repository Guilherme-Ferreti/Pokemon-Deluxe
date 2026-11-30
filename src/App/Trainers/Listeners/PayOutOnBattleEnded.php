<?php

declare(strict_types=1);

namespace App\Trainers\Listeners;

use App\Battle\Events\BattleEnded;
use App\Economy\Actions\AddMoneyAction;
use App\Trainers\Actions\RecordTrainerVictoryAction;
use App\Trainers\Events\BadgeEarned;
use App\Trainers\Mechanics\TrainerPayoutCalculator;
use App\Trainers\Queries\BadgesQuery;
use Illuminate\Support\Facades\DB;
use LogicException;
use Shared\Enums\BattleLogKind;
use Shared\Enums\BattleType;
use Shared\Enums\TrainerRole;
use Shared\Models\Battle;
use Shared\Models\Trainer;
use Shared\Models\User;
use Shared\ValueObjects\BattleLogEntry;

final class PayOutOnBattleEnded
{
    public function handle(BattleEnded $event): void
    {
        if (! $event->isWin || ! in_array($event->type, [BattleType::TRAINER, BattleType::GYM], true)) {
            return;
        }

        $user = User::query()->findOrFail($event->userId);

        $newBadgeLeader = DB::transaction(function () use ($event, $user): ?Trainer {
            $battle = Battle::query()->whereKey($event->battleId)->lockForUpdate()->firstOrFail();

            $payout = new TrainerPayoutCalculator()->battlePayout($battle->state);

            if ($payout > 0) {
                new AddMoneyAction()->handle($user, $payout);

                $battle->update(['state' => $battle->state->withLogEntries([
                    new BattleLogEntry($battle->state->endTurn(), BattleLogKind::RESULT, 'You got ₽ ' . number_format($payout) . ' for winning!'),
                ])]);
            }

            if ($event->trainerId === null) {
                return null;
            }

            $trainer    = Trainer::query()->findOrFail($event->trainerId);
            $isFirstWin = new RecordTrainerVictoryAction()->handle($user, $trainer);

            return $isFirstWin && $trainer->role === TrainerRole::GYM_LEADER ? $trainer : null;
        });

        if ($newBadgeLeader !== null) {
            $this->dispatchBadgeEarned($user, $newBadgeLeader);
        }
    }

    private function dispatchBadgeEarned(User $user, Trainer $leader): void
    {
        $region = $leader->region ?? throw new LogicException("Gym leader [{$leader->id}] has no region.");

        BadgeEarned::dispatch($user->id, $leader->id, $region, new BadgesQuery()->handle($user, $region)->count());
    }
}
