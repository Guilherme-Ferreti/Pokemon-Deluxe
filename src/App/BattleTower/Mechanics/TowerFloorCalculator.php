<?php

declare(strict_types=1);

namespace App\BattleTower\Mechanics;

final class TowerFloorCalculator
{
    public function isCheckpoint(int $floor): bool
    {
        return $this->checkpointNumber($floor) !== null;
    }

    public function nextCheckpoint(int $floor): int
    {
        return $this->checkpointFloor($this->firstCheckpointNumberFrom($floor));
    }

    public function previousCheckpoint(int $floor): int
    {
        $checkpointNumber = $this->firstCheckpointNumberFrom($floor);

        return $checkpointNumber > 1 ? $this->checkpointFloor($checkpointNumber - 1) : 0;
    }

    public function opponentLevel(int $floor): int
    {
        return min($floor, $this->maxLevel());
    }

    public function opponentBoost(int $floor): int
    {
        $floorsPastMaxLevel = max(0, $floor - $this->maxLevel());

        return min((int) round($floorsPastMaxLevel / $this->floorsPerBoost()), (int) config('game.pokemon.max_boost'));
    }

    public function teamSize(int $floor): int
    {
        return $this->isCheckpoint($floor)
            ? (int) config('game.battle_tower.checkpoint_team_size')
            : (int) config('game.battle_tower.team_size');
    }

    public function battlePoints(int $floor): int
    {
        $checkpointBonus = ($this->checkpointNumber($floor) ?? 0) * (int) config('game.battle_tower.points_per_checkpoint_number');

        return (int) config('game.battle_tower.points_per_floor') + $checkpointBonus;
    }

    public function allowsLegendaries(int $floor): bool
    {
        return $floor > (int) config('game.battle_tower.legendaries_after_floor');
    }

    private function checkpointNumber(int $floor): ?int
    {
        $checkpointNumber = $this->firstCheckpointNumberFrom($floor);

        return $this->checkpointFloor($checkpointNumber) === $floor ? $checkpointNumber : null;
    }

    private function firstCheckpointNumberFrom(int $floor): int
    {
        $checkpointNumber = 1;

        while ($this->checkpointFloor($checkpointNumber) < $floor) {
            $checkpointNumber++;
        }

        return $checkpointNumber;
    }

    private function checkpointFloor(int $checkpointNumber): int
    {
        $firstCheckpoint = (int) config('game.battle_tower.first_checkpoint');
        $gapStep         = (int) config('game.battle_tower.checkpoint_gap_step');

        return $firstCheckpoint * $checkpointNumber + intdiv($gapStep * $checkpointNumber * ($checkpointNumber - 1), 2);
    }

    private function maxLevel(): int
    {
        return (int) config('game.pokemon.max_level');
    }

    private function floorsPerBoost(): int
    {
        return (int) config('game.battle_tower.floors_per_boost');
    }
}
