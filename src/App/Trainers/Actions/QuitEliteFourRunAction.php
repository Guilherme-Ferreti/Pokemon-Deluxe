<?php

declare(strict_types=1);

namespace App\Trainers\Actions;

use App\Trainers\Exceptions\EliteFourBattleOngoingException;
use App\Trainers\Exceptions\EliteFourRunNotActiveException;
use Illuminate\Support\Facades\DB;
use Shared\Enums\BattleStatus;
use Shared\Enums\EliteFourRunStatus;
use Shared\Models\EliteFourRun;

final class QuitEliteFourRunAction
{
    private EliteFourRun $run;

    public function handle(EliteFourRun $run): void
    {
        DB::transaction(function () use ($run): void {
            $this->run = EliteFourRun::query()->with('battle')->whereKey($run->id)->lockForUpdate()->firstOrFail();

            $this->ensureRunIsActive();
            $this->ensureRunBattleIsNotOngoing();

            $this->run->update(['status' => EliteFourRunStatus::QUIT]);
        });
    }

    private function ensureRunIsActive(): void
    {
        throw_if($this->run->status !== EliteFourRunStatus::ACTIVE, EliteFourRunNotActiveException::class);
    }

    private function ensureRunBattleIsNotOngoing(): void
    {
        throw_if($this->run->battle?->status === BattleStatus::ONGOING, EliteFourBattleOngoingException::class);
    }
}
