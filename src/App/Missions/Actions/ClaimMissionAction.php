<?php

declare(strict_types=1);

namespace App\Missions\Actions;

use App\Missions\Exceptions\MissionNotClaimableException;
use Illuminate\Support\Facades\DB;
use Shared\Models\UserMission;
use Shared\ValueObjects\MissionReward;

final class ClaimMissionAction
{
    private UserMission $mission;

    private bool $acceptOverflow;

    public function handle(UserMission $mission, bool $acceptOverflow = false): MissionReward
    {
        $this->mission        = $mission;
        $this->acceptOverflow = $acceptOverflow;

        return DB::transaction(fn (): MissionReward => $this->claimMission());
    }

    private function claimMission(): MissionReward
    {
        $this->lockMission();

        $this->ensureMissionIsClaimable();

        $givenReward = new GrantRewardAction()->handle(
            user: $this->mission->user,
            reward: $this->mission->reward,
            acceptOverflow: $this->acceptOverflow,
        );

        $this->mission->update(['claimed_at' => now()]);

        return $givenReward;
    }

    private function lockMission(): void
    {
        $this->mission = UserMission::query()->whereKey($this->mission->id)->lockForUpdate()->firstOrFail();
    }

    private function ensureMissionIsClaimable(): void
    {
        throw_unless($this->mission->isClaimable(), fn () => new MissionNotClaimableException($this->mission));
    }
}
