<?php

declare(strict_types=1);

use App\Missions\Mechanics\MissionStreakCalculator;
use Shared\Models\User;

it('grows the streak after yesterday and starts over otherwise', function (?int $daysAgo, int $expectedStreak) {
    $user = User::factory()->make([
        'mission_streak'           => 4,
        'streak_last_completed_on' => $daysAgo === null ? null : today()->subDays($daysAgo),
    ]);

    expect(new MissionStreakCalculator()->streakAfterFinishingToday($user))->toBe($expectedStreak);
})->with([
    'yesterday'    => [1, 5],
    'two days ago' => [2, 1],
    'never'        => [null, 1],
]);

it('shows the streak only while it is unbroken', function (?int $daysAgo, int $expectedStreak) {
    $user = User::factory()->make([
        'mission_streak'           => 4,
        'streak_last_completed_on' => $daysAgo === null ? null : today()->subDays($daysAgo),
    ]);

    expect(new MissionStreakCalculator()->shownStreak($user))->toBe($expectedStreak);
})->with([
    'today'        => [0, 4],
    'yesterday'    => [1, 4],
    'two days ago' => [2, 0],
    'never'        => [null, 0],
]);

it('earns a bonus on every multiple of the bonus days', function (int $streak, bool $expectedBonus) {
    expect(new MissionStreakCalculator()->earnsBonus($streak))->toBe($expectedBonus);
})->with([
    [0, false],
    [6, false],
    [7, true],
    [8, false],
    [14, true],
]);
