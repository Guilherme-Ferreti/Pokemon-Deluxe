<?php

declare(strict_types=1);

namespace App\Missions\Actions;

use App\Missions\Exceptions\MissionNotRerollableException;
use App\Missions\Exceptions\RerollAlreadyUsedException;
use App\Missions\Mechanics\DailyMissionRoller;
use Illuminate\Support\Facades\DB;
use LogicException;
use Shared\Enums\MissionDifficulty;
use Shared\Enums\MissionKind;
use Shared\Models\User;
use Shared\Models\UserMission;

final class RerollDailyMissionAction
{
    private UserMission $mission;

    private User $user;

    public function handle(UserMission $mission): UserMission
    {
        $this->mission = $mission;

        DB::transaction(fn () => $this->rerollDailyMission());

        return $this->mission;
    }

    private function rerollDailyMission(): void
    {
        $this->user = User::query()->whereKey($this->mission->user_id)->lockForUpdate()->firstOrFail();
        $this->mission->refresh();

        $this->ensureMissionIsRerollable();
        $this->ensureRerollIsNotUsed();

        $newDailyMission = new DailyMissionRoller()->rollReplacement($this->difficulty(), $this->mission->goal);

        $this->mission->update([
            'description'     => $newDailyMission->description,
            'goal'            => $newDailyMission->goal,
            'goal_parameters' => $newDailyMission->goalParameters,
            'target'          => $newDailyMission->target,
            'progress'        => 0,
            'reward'          => $newDailyMission->reward,
        ]);

        $this->user->last_reroll_on = today();
        $this->user->save();
    }

    private function ensureMissionIsRerollable(): void
    {
        $isRerollable = $this->mission->kind === MissionKind::DAILY
            && $this->mission->date?->isToday() === true
            && ! $this->mission->isCompleted();

        throw_unless($isRerollable, MissionNotRerollableException::class);
    }

    private function ensureRerollIsNotUsed(): void
    {
        throw_if($this->user->last_reroll_on?->isToday() === true, RerollAlreadyUsedException::class);
    }

    private function difficulty(): MissionDifficulty
    {
        return $this->mission->difficulty ?? throw new LogicException('A daily mission must have a difficulty.');
    }
}
