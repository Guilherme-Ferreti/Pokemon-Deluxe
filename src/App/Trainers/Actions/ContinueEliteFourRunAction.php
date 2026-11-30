<?php

declare(strict_types=1);

namespace App\Trainers\Actions;

use App\Battle\Actions\StartTrainerBattleAction;
use App\Trainers\Exceptions\EliteFourRunNotActiveException;
use App\Trainers\Queries\EliteFourOpponentQuery;
use Illuminate\Support\Facades\DB;
use Shared\Enums\BattleType;
use Shared\Enums\EliteFourRunStatus;
use Shared\Models\Battle;
use Shared\Models\EliteFourRun;

final class ContinueEliteFourRunAction
{
    private EliteFourRun $run;

    public function handle(EliteFourRun $run): Battle
    {
        return DB::transaction(function () use ($run): Battle {
            $this->run = EliteFourRun::query()->whereKey($run->id)->lockForUpdate()->firstOrFail();

            $this->ensureRunIsActive();

            $opponent = new EliteFourOpponentQuery()->handle($this->run->region, $this->run->stage)->firstOrFail();

            $battle = new StartTrainerBattleAction()->handle(
                user: $this->run->user,
                type: BattleType::ELITE_FOUR,
                opponentTeam: $opponent->team()->with('species')->get()->all(),
                trainer: $opponent,
            );

            $this->run->update(['battle_id' => $battle->id]);

            return $battle;
        });
    }

    private function ensureRunIsActive(): void
    {
        throw_if($this->run->status !== EliteFourRunStatus::ACTIVE, EliteFourRunNotActiveException::class);
    }
}
