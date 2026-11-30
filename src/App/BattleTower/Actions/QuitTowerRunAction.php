<?php

declare(strict_types=1);

namespace App\BattleTower\Actions;

use App\BattleTower\Exceptions\TowerBattleOngoingException;
use App\BattleTower\Exceptions\TowerRunNotActiveException;
use Illuminate\Support\Facades\DB;
use Shared\Enums\BattleStatus;
use Shared\Enums\TowerRunStatus;
use Shared\Models\TowerRun;

final class QuitTowerRunAction
{
    private TowerRun $run;

    public function handle(TowerRun $run): void
    {
        DB::transaction(function () use ($run): void {
            $this->run = TowerRun::query()->with(['battle', 'user'])->whereKey($run->id)->lockForUpdate()->firstOrFail();

            $this->ensureRunIsActive();
            $this->ensureRunBattleIsNotOngoing();

            new EndTowerRunAction()->handle($this->run);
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
