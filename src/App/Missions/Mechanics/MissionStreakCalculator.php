<?php

declare(strict_types=1);

namespace App\Missions\Mechanics;

use Shared\Models\User;

final class MissionStreakCalculator
{
    public function streakAfterFinishingToday(User $user): int
    {
        return $user->streak_last_completed_on?->isYesterday() === true ? $user->mission_streak + 1 : 1;
    }

    public function shownStreak(User $user): int
    {
        $lastCompletedOn = $user->streak_last_completed_on;

        return $lastCompletedOn !== null && ($lastCompletedOn->isToday() || $lastCompletedOn->isYesterday()) ? $user->mission_streak : 0;
    }

    public function earnsBonus(int $streak): bool
    {
        return $streak > 0 && $streak % $this->bonusEvery() === 0;
    }

    private function bonusEvery(): int
    {
        return (int) config('game.missions.streak_bonus_every');
    }
}
