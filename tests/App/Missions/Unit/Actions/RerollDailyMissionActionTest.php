<?php

declare(strict_types=1);

use App\Missions\Actions\RerollDailyMissionAction;
use App\Missions\Exceptions\MissionNotRerollableException;
use App\Missions\Exceptions\RerollAlreadyUsedException;
use Shared\Enums\MissionDifficulty;
use Shared\Enums\MissionGoal;
use Shared\Models\User;
use Shared\Models\UserMission;
use Shared\ValueObjects\MissionReward;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\travel;

beforeEach(function () {
    config(['missions.daily_templates' => [
        ['difficulty' => 'easy', 'goal' => 'catch-pokemon', 'description' => 'Catch {target} Pokémon', 'target' => [5, 10], 'parameters' => [], 'reward' => ['money' => 1000, 'items' => []], 'enabled' => true],
        ['difficulty' => 'easy', 'goal' => 'hatch-eggs', 'description' => 'Hatch {target} egg|Hatch {target} eggs', 'target' => [1, 2], 'parameters' => [], 'reward' => ['money' => 2000, 'items' => []], 'enabled' => true],
    ]]);
});

it('replaces the mission with another of the same difficulty and uses the reroll', function () {
    $user    = User::factory()->create();
    $mission = UserMission::factory()->for($user)->create([
        'difficulty' => MissionDifficulty::EASY,
        'goal'       => MissionGoal::CATCH_POKEMON,
        'target'     => 8,
        'progress'   => 3,
    ]);

    $rerolledMission = new RerollDailyMissionAction()->handle($mission);

    assertDatabaseCount(UserMission::class, 1);

    expect($rerolledMission->id)->toBe($mission->id)
        ->and($rerolledMission->difficulty)->toBe(MissionDifficulty::EASY)
        ->and($rerolledMission->goal)->toBe(MissionGoal::HATCH_EGGS)
        ->and($rerolledMission->description)->toStartWith('Hatch')
        ->and($rerolledMission->progress)->toBe(0)
        ->and($rerolledMission->reward->equals(new MissionReward(money: 2000)))->toBeTrue()
        ->and($user->fresh()?->last_reroll_on?->isToday())->toBeTrue();
});

it('refuses a second reroll the same day and allows one the next day', function () {
    $user          = User::factory()->create();
    $firstMission  = UserMission::factory()->for($user)->create(['difficulty' => MissionDifficulty::EASY]);
    $secondMission = UserMission::factory()->for($user)->create(['difficulty' => MissionDifficulty::EASY]);

    new RerollDailyMissionAction()->handle($firstMission);

    $secondGoal = $secondMission->goal;

    expect(fn () => new RerollDailyMissionAction()->handle($secondMission))
        ->toThrow(RerollAlreadyUsedException::class)
        ->and($secondMission->fresh()?->goal)->toBe($secondGoal);

    travel(1)->days();

    $nextDaysMission = UserMission::factory()->for($user)->create(['difficulty' => MissionDifficulty::EASY]);

    new RerollDailyMissionAction()->handle($nextDaysMission);

    expect($user->fresh()?->last_reroll_on?->isToday())->toBeTrue();
});

it('refuses a mission that is not one of today\'s unfinished dailies', function (Closure $createMission) {
    $user    = User::factory()->create();
    $mission = $createMission($user);

    expect(fn () => new RerollDailyMissionAction()->handle($mission))
        ->toThrow(MissionNotRerollableException::class)
        ->and($user->fresh()?->last_reroll_on)->toBeNull();
})->with([
    'completed'    => [fn (User $user) => UserMission::factory()->for($user)->completed()->create(['difficulty' => MissionDifficulty::EASY])],
    'claimed'      => [fn (User $user) => UserMission::factory()->for($user)->claimed()->create(['difficulty' => MissionDifficulty::EASY])],
    'yesterday\'s' => [fn (User $user) => UserMission::factory()->for($user)->create(['difficulty' => MissionDifficulty::EASY, 'date' => today()->subDay()])],
    'achievement'  => [fn (User $user) => UserMission::factory()->for($user)->forAchievement()->create()],
]);
