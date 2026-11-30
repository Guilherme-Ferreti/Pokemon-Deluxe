<?php

declare(strict_types=1);

namespace App\Trainers\Mechanics;

use Shared\ValueObjects\BattleState;
use Shared\ValueObjects\Combatant;

final class TrainerPayoutCalculator
{
    public function payout(int $fullPayout, float $trainerAverageLevel, float $fieldAverageLevel): int
    {
        return (int) floor(round($fullPayout * $this->payoutRatio($trainerAverageLevel, $fieldAverageLevel), 6));
    }

    public function battlePayout(BattleState $state): int
    {
        return $this->payout(
            fullPayout: $state->trainerPayout,
            trainerAverageLevel: $this->averageLevel($state->opponentSide->combatants),
            fieldAverageLevel: $this->averageLevel(array_values(array_filter($state->playerSide->combatants, fn (Combatant $combatant) => $combatant->hasEnteredField))),
        );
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

    private function minPayoutRatio(): float
    {
        return (float) config('game.trainers.min_payout_ratio');
    }
}
