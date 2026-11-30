<?php

declare(strict_types=1);

use App\Trainers\Mechanics\TrainerPayoutCalculator;

it('shrinks the payout as the player outlevels the trainer', function (float $fieldAverageLevel, int $expectedPayout) {
    expect(new TrainerPayoutCalculator()->payout(10_000, 40, $fieldAverageLevel))->toBe($expectedPayout);
})->with([
    'Lv 30'  => [30, 10_000],
    'Lv 40'  => [40, 10_000],
    'Lv 50'  => [50, 8_000],
    'Lv 80'  => [80, 5_000],
    'Lv 100' => [100, 4_000],
]);

it('never pays less than the minimum share', function () {
    expect(new TrainerPayoutCalculator()->payout(10_000, 5, 100))->toBe(1_000);
});

it('rounds the payout down', function () {
    expect(new TrainerPayoutCalculator()->payout(1_000, 20, 30))->toBe(666);
});

it('pays a trainer met while exploring per level of its team average level, rounded down', function (float $teamAverageLevel, int $expectedPayout) {
    config(['game.trainers.explore_payout_per_level' => 100]);

    expect(new TrainerPayoutCalculator()->fullExplorePayout($teamAverageLevel))->toBe($expectedPayout);
})->with([
    'whole level'      => [7.0, 700],
    'half level'       => [6.5, 650],
    'third of a level' => [19 / 3, 633],
]);
