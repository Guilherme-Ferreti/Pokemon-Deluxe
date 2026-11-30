<?php

declare(strict_types=1);

namespace App\Trainers\Mechanics;

final class TrainerPayoutCalculator
{
    public function payout(int $fullPayout, float $trainerAverageLevel, float $fieldAverageLevel): int
    {
        return (int) floor(round($fullPayout * $this->payoutRatio($trainerAverageLevel, $fieldAverageLevel), 6));
    }

    public function fullExplorePayout(float $teamAverageLevel): int
    {
        return (int) floor(round((int) config('game.trainers.explore_payout_per_level') * $teamAverageLevel, 6));
    }

    private function payoutRatio(float $trainerAverageLevel, float $fieldAverageLevel): float
    {
        if ($fieldAverageLevel <= 0) {
            return 1.0;
        }

        return min(1.0, max($this->minPayoutRatio(), $trainerAverageLevel / $fieldAverageLevel));
    }

    private function minPayoutRatio(): float
    {
        return (float) config('game.trainers.min_payout_ratio');
    }
}
