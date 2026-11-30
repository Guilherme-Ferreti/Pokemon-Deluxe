<?php

declare(strict_types=1);

use Shared\Enums\MissionDifficulty;
use Shared\Models\User;
use Shared\Models\UserMission;

use function Pest\Laravel\actingAs;

it('shows today\'s missions and the streak without errors', function () {
    $user    = User::factory()->create(['mission_streak' => 4, 'streak_last_completed_on' => today()->subDay()]);
    $mission = UserMission::factory()->for($user)->create([
        'difficulty'  => MissionDifficulty::EASY,
        'description' => 'Catch 5 Pokémon',
        'target'      => 5,
        'progress'    => 3,
    ]);

    actingAs($user);

    visit(route('missions.web.index'))
        ->assertNoSmoke()
        ->assertNoAccessibilityIssues()
        ->assertSeeIn('@page-header__title', 'Missions')
        ->assertSeeIn("@mission-{$mission->id}-card", 'Catch 5 Pokémon')
        ->assertSeeIn("@mission-{$mission->id}-card__progress-indicator", '3 / 5')
        ->assertSeeIn('@mission-streak-card', 'Streak: 4 days')
        ->assertNoJavascriptErrors();
});

it('says all is done once every daily is claimed', function () {
    $user = User::factory()->create(['mission_streak' => 5, 'streak_last_completed_on' => today()]);

    UserMission::factory()->for($user)->claimed()->count(3)->create();

    actingAs($user);

    visit(route('missions.web.index'))
        ->assertSeeIn('@missions-all-done-card', 'All done for today')
        ->assertSeeIn('@missions-all-done-card', 'Your streak is now 5 days.')
        ->assertNoJavascriptErrors();
});
