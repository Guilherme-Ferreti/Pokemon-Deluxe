<?php

declare(strict_types=1);

use App\Missions\Actions\AdvanceMissionsAction;
use Shared\Enums\MissionGoal;
use Shared\Enums\PokemonType;
use Shared\Models\Achievement;
use Shared\Models\User;
use Shared\Models\UserMission;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\travel;

it('adds the amount to every open matching daily and achievement', function () {
    $user        = User::factory()->create();
    $daily       = UserMission::factory()->for($user)->create(['goal' => MissionGoal::SPEND_MONEY, 'target' => 10_000]);
    $achievement = UserMission::factory()->for($user)->forAchievement(Achievement::factory()->create(['goal' => MissionGoal::SPEND_MONEY, 'target' => 50_000]))->create();
    $otherGoal   = UserMission::factory()->for($user)->create(['goal' => MissionGoal::CATCH_POKEMON, 'target' => 5]);

    new AdvanceMissionsAction()->handle($user, MissionGoal::SPEND_MONEY, [], 3_000);

    assertDatabaseCount(UserMission::class, 3);

    expect($daily->fresh()?->progress)->toBe(3_000)
        ->and($achievement->fresh()?->progress)->toBe(3_000)
        ->and($otherGoal->fresh()?->progress)->toBe(0);
});

it('does not advance a mission whose parameters do not fit', function () {
    $user    = User::factory()->create();
    $mission = UserMission::factory()->for($user)->create(['goal' => MissionGoal::CATCH_POKEMON_OF_TYPE, 'goal_parameters' => ['type' => 'water']]);

    new AdvanceMissionsAction()->handle($user, MissionGoal::CATCH_POKEMON_OF_TYPE, ['types' => [PokemonType::FIRE]]);

    expect($mission->fresh()?->progress)->toBe(0);
});

it('caps progress at the target and completes the mission once', function () {
    $user    = User::factory()->create();
    $mission = UserMission::factory()->for($user)->create(['goal' => MissionGoal::CATCH_POKEMON, 'target' => 5, 'progress' => 4]);

    new AdvanceMissionsAction()->handle($user, MissionGoal::CATCH_POKEMON, [], 3);

    $completedAt = $mission->fresh()?->completed_at;

    travel(1)->minutes();

    new AdvanceMissionsAction()->handle($user, MissionGoal::CATCH_POKEMON);

    $mission->refresh();

    expect($mission->progress)->toBe(5)
        ->and($completedAt)->not->toBeNull()
        ->and($mission->completed_at?->equalTo($completedAt))->toBeTrue();
});

it('does not advance yesterday\'s dailies', function () {
    $user      = User::factory()->create();
    $yesterday = UserMission::factory()->for($user)->create(['goal' => MissionGoal::CATCH_POKEMON, 'date' => today()->subDay()]);
    UserMission::factory()->for($user)->create(['goal' => MissionGoal::HATCH_EGGS]);

    new AdvanceMissionsAction()->handle($user, MissionGoal::CATCH_POKEMON);

    expect($yesterday->fresh()?->progress)->toBe(0);
});

it('keeps the highest value seen for reach goals', function (MissionGoal $goal) {
    $user    = User::factory()->create();
    $mission = UserMission::factory()->for($user)->create(['goal' => $goal, 'target' => 100, 'progress' => 40]);

    new AdvanceMissionsAction()->handle($user, $goal, [], 30);

    expect($mission->fresh()?->progress)->toBe(40);

    new AdvanceMissionsAction()->handle($user, $goal, [], 45);

    expect($mission->fresh()?->progress)->toBe(45);
})->with([MissionGoal::REACH_LEVEL, MissionGoal::REACH_BOOST]);
