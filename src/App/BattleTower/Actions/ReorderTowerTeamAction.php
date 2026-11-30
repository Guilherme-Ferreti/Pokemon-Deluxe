<?php

declare(strict_types=1);

namespace App\BattleTower\Actions;

use App\BattleTower\Exceptions\TowerBattleOngoingException;
use App\BattleTower\Exceptions\TowerRunNotActiveException;
use Illuminate\Support\Facades\DB;
use Shared\Enums\BattleStatus;
use Shared\Enums\TowerRunStatus;
use Shared\Models\TowerRun;

final class ReorderTowerTeamAction
{
    private TowerRun $run;

    /**
     * @param  list<string>  $pokemonIds
     */
    public function handle(TowerRun $run, array $pokemonIds): void
    {
        DB::transaction(function () use ($run, $pokemonIds): void {
            $this->run = TowerRun::query()->with('battle')->whereKey($run->id)->lockForUpdate()->firstOrFail();

            $this->ensureRunIsActive();
            $this->ensureRunBattleIsNotOngoing();

            $this->run->update(['team' => $this->run->team->reordered($pokemonIds)]);
        });
    }

    private function ensureRunIsActive(): void
    {
        throw_if($this->run->status !== TowerRunStatus::ACTIVE, TowerRunNotActiveException::class);
    }

    private function ensureRunBattleIsNotOngoing(): void
    {
        throw_if($this->run->battle?->status === BattleStatus::ONGOING, TowerBattleOngoingException::class);
    }
}
