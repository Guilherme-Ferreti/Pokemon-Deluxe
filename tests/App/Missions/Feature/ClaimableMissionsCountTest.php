<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Shared\Enums\MissionGoal;
use Shared\Enums\MissionKind;
use Shared\Models\User;
use Shared\Models\UserMission;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('shares no missions count with guests', function () {
    get(route('auth.web.login.create'))
        ->assertInertia(fn (Assert $page) => $page->where('missions', null));
});

it('shares how many missions are ready to claim', function () {
    $user = User::factory()->create();

    UserMission::factory()->for($user)->completed()->create();
    UserMission::factory()->for($user)->completed()->create(['kind' => MissionKind::STREAK_BONUS, 'difficulty' => null, 'goal' => MissionGoal::KEEP_DAILY_STREAK]);
    UserMission::factory()->for($user)->forAchievement()->completed()->create();

    UserMission::factory()->for($user)->create();
    UserMission::factory()->for($user)->claimed()->create();
    UserMission::factory()->for($user)->forAchievement()->create();
    UserMission::factory()->for($user)->completed()->create(['date' => today()->subDay()]);
    UserMission::factory()->completed()->create();

    actingAs($user);

    get(route('dashboard.web.home'))
        ->assertInertia(fn (Assert $page) => $page->where('missions.claimableCount', 3));
});
