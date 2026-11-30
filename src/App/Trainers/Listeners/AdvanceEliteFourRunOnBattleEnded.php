<?php

declare(strict_types=1);

namespace App\Trainers\Listeners;

use App\Battle\Events\BattleEnded;
use App\Economy\Actions\AddMoneyAction;
use App\Trainers\Actions\RecordTrainerVictoryAction;
use App\Trainers\Events\ChampionDefeated;
use Illuminate\Support\Facades\DB;
use Shared\Enums\BattleLogKind;
use Shared\Enums\BattleType;
use Shared\Enums\EliteFourRunStatus;
use Shared\Models\Battle;
use Shared\Models\EliteFourRun;
use Shared\Models\Trainer;
use Shared\Models\User;
use Shared\ValueObjects\BattleLogEntry;

final class AdvanceEliteFourRunOnBattleEnded
{
    private bool $isFirstChampionWin = false;

    public function handle(BattleEnded $event): void
    {
        if ($event->type !== BattleType::ELITE_FOUR) {
            return;
        }

        $wonRun = DB::transaction(function () use ($event): ?EliteFourRun {
            $run = EliteFourRun::query()
                ->where('battle_id', $event->battleId)
                ->active()
                ->lockForUpdate()
                ->first();

            if ($run === null) {
                return null;
            }

            if (! $event->isWin) {
                $run->update(['status' => EliteFourRunStatus::LOST]);

                return null;
            }

            if (! $run->isAtChampion()) {
                $run->update(['stage' => $run->stage + 1]);

                return null;
            }

            return $this->crownChampion($run, $event);
        });

        if ($wonRun !== null) {
            ChampionDefeated::dispatch($event->userId, (string) $event->trainerId, $wonRun->region, $this->isFirstChampionWin);
        }
    }

    private function crownChampion(EliteFourRun $run, BattleEnded $event): EliteFourRun
    {
        $user     = User::query()->findOrFail($event->userId);
        $champion = Trainer::query()->findOrFail($event->trainerId);

        $this->isFirstChampionWin = new RecordTrainerVictoryAction()->handle($user, $champion);

        $prize = $this->isFirstChampionWin ? (int) config('game.trainers.champion_prize') : 0;

        if ($prize > 0) {
            new AddMoneyAction()->handle($user, $prize);

            $this->logChampionPrize($event->battleId, $run, $prize);
        }

        $run->update(['status' => EliteFourRunStatus::WON, 'champion_prize' => $prize]);

        return $run;
    }

    private function logChampionPrize(string $battleId, EliteFourRun $run, int $prize): void
    {
        $battle = Battle::query()->whereKey($battleId)->lockForUpdate()->firstOrFail();

        $battle->update(['state' => $battle->state->withLogEntries([
            new BattleLogEntry($battle->state->endTurn(), BattleLogKind::RESULT, "You're the {$run->region->label()} Champion! You got ₽ " . number_format($prize) . '.'),
        ])]);
    }
}
