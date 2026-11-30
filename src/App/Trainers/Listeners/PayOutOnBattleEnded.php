<?php

declare(strict_types=1);

namespace App\Trainers\Listeners;

use App\Battle\Events\BattleEnded;
use App\Economy\Actions\AddMoneyAction;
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
use Shared\Models\TrainerVictory;
use Shared\Models\User;
use Shared\ValueObjects\BattleLogEntry;
use Shared\ValueObjects\BattleSide;
use Shared\ValueObjects\Combatant;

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

            $payout = new TrainerPayoutCalculator()->payout(
                fullPayout: $battle->state->trainerPayout,
                trainerAverageLevel: $this->averageLevel($battle->state->opponentSide->combatants),
                fieldAverageLevel: $this->averageLevel($this->fieldCombatants($battle->state->playerSide)),
            );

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
            $isFirstWin = $this->recordVictory($user, $trainer);

            return $isFirstWin && $trainer->role === TrainerRole::GYM_LEADER ? $trainer : null;
        });

        if ($newBadgeLeader !== null) {
            $this->dispatchBadgeEarned($user, $newBadgeLeader);
        }
    }

    /**
     * @return list<Combatant>
     */
    private function fieldCombatants(BattleSide $playerSide): array
    {
        return array_values(array_filter($playerSide->combatants, fn (Combatant $combatant) => $combatant->hasEnteredField));
    }

    /**
     * @param  list<Combatant>  $combatants
     */
    private function averageLevel(array $combatants): float
    {
        if ($combatants === []) {
            return 0.0;
        }

        return array_sum(array_map(fn (Combatant $combatant) => $combatant->level, $combatants)) / count($combatants);
    }

    private function recordVictory(User $user, Trainer $trainer): bool
    {
        $victory = TrainerVictory::query()->firstOrCreate(
            ['user_id' => $user->id, 'trainer_id' => $trainer->id],
            ['wins' => 0, 'first_won_at' => now()],
        );

        $victory->increment('wins');

        return $victory->wasRecentlyCreated;
    }

    private function dispatchBadgeEarned(User $user, Trainer $leader): void
    {
        $region = $leader->region ?? throw new LogicException("Gym leader [{$leader->id}] has no region.");

        BadgeEarned::dispatch($user->id, $leader->id, $region, new BadgesQuery()->handle($user, $region)->count());
    }
}
