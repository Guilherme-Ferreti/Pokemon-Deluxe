<?php

declare(strict_types=1);

use App\BattleTower\Mechanics\TowerFloorCalculator;

it('places the first five checkpoints with each gap 5 floors longer', function () {
    $checkpoints = array_values(array_filter(range(1, 100), fn (int $floor) => new TowerFloorCalculator()->isCheckpoint($floor)));

    expect($checkpoints)->toBe([10, 25, 45, 70, 100]);
});

it('finds the next checkpoint from a floor, counting the floor itself', function (int $floor, int $expectedCheckpoint) {
    expect(new TowerFloorCalculator()->nextCheckpoint($floor))->toBe($expectedCheckpoint);
})->with([
    'floor 1'  => [1, 10],
    'floor 10' => [10, 10],
    'floor 11' => [11, 25],
    'floor 39' => [39, 45],
    'floor 71' => [71, 100],
]);

it('finds the checkpoint before a floor, or 0 before the first', function (int $floor, int $expectedCheckpoint) {
    expect(new TowerFloorCalculator()->previousCheckpoint($floor))->toBe($expectedCheckpoint);
})->with([
    'floor 1'  => [1, 0],
    'floor 10' => [10, 0],
    'floor 11' => [11, 10],
    'floor 45' => [45, 25],
    'floor 46' => [46, 45],
]);

it('raises the opponent level up to 100, then the boost', function (int $floor, int $expectedLevel, int $expectedBoost) {
    $calculator = new TowerFloorCalculator;

    expect($calculator->opponentLevel($floor))->toBe($expectedLevel)
        ->and($calculator->opponentBoost($floor))->toBe($expectedBoost);
})->with([
    'floor 1'    => [1, 1, 0],
    'floor 100'  => [100, 100, 0],
    'floor 101'  => [101, 100, 0],
    'floor 550'  => [550, 100, 50],
    'floor 1000' => [1000, 100, 100],
]);

it('never boosts the opponent past the max boost', function () {
    config(['game.battle_tower.floors_per_boost' => 1]);

    expect(new TowerFloorCalculator()->opponentBoost(1000))->toBe(100);
});

it('sends 3 pokemon on normal floors and 6 on checkpoints', function (int $floor, int $expectedSize) {
    expect(new TowerFloorCalculator()->teamSize($floor))->toBe($expectedSize);
})->with([
    'floor 9'  => [9, 3],
    'floor 10' => [10, 6],
    'floor 11' => [11, 3],
    'floor 25' => [25, 6],
]);

it('gives 1 Battle Point per floor plus 5 x the checkpoint number on checkpoints', function (int $floor, int $expectedPoints) {
    expect(new TowerFloorCalculator()->battlePoints($floor))->toBe($expectedPoints);
})->with([
    'normal floor'   => [38, 1],
    '1st checkpoint' => [10, 6],
    '2nd checkpoint' => [25, 11],
    '5th checkpoint' => [100, 26],
]);

it('allows legendaries only after floor 50', function (int $floor, bool $expected) {
    expect(new TowerFloorCalculator()->allowsLegendaries($floor))->toBe($expected);
})->with([
    'floor 50' => [50, false],
    'floor 51' => [51, true],
]);
