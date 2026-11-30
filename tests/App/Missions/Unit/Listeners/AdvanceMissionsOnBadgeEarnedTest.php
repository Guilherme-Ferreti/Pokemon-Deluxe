<?php

declare(strict_types=1);

use App\Missions\Listeners\AdvanceMissionsOnBadgeEarned;
use App\Trainers\Events\BadgeEarned;
use Shared\Enums\MissionGoal;
use Shared\Enums\Region;
use Shared\Models\User;
use Shared\Models\UserMission;

it('counts the badge for beat gym and sets the region badge count', function () {
    $user         = User::factory()->create();
    $beatGym      = UserMission::factory()->for($user)->create(['goal' => MissionGoal::BEAT_GYM, 'target' => 72, 'progress' => 4]);
    $regionBadges = UserMission::factory()->for($user)->create(['goal' => MissionGoal::EARN_REGION_BADGES, 'target' => 8, 'progress' => 5]);

    new AdvanceMissionsOnBadgeEarned()->handle(new BadgeEarned(
        userId: $user->id,
        leaderId: 'leader-id',
        region: Region::JOHTO,
        regionBadgeCount: 3,
    ));

    expect($beatGym->fresh()?->progress)->toBe(5)
        ->and($regionBadges->fresh()?->progress)->toBe(5);
});

it('completes earn region badges with the eighth badge', function () {
    $user         = User::factory()->create();
    $regionBadges = UserMission::factory()->for($user)->create(['goal' => MissionGoal::EARN_REGION_BADGES, 'target' => 8, 'progress' => 7]);

    new AdvanceMissionsOnBadgeEarned()->handle(new BadgeEarned(
        userId: $user->id,
        leaderId: 'leader-id',
        region: Region::KANTO,
        regionBadgeCount: 8,
    ));

    expect($regionBadges->fresh()?->progress)->toBe(8)
        ->and($regionBadges->fresh()?->completed_at)->not->toBeNull();
});
