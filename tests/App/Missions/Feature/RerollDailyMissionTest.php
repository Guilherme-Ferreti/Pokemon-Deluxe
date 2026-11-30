<?php

declare(strict_types=1);

use Shared\Enums\MissionDifficulty;
use Shared\Enums\MissionGoal;
use Shared\Models\User;
use Shared\Models\UserMission;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

beforeEach(function () {
    config(['missions.daily_templates' => [
        ['difficulty' => 'easy', 'goal' => 'catch-pokemon', 'description' => 'Catch {target} Pokémon', 'target' => [5, 10], 'parameters' => [], 'reward' => ['money' => 1000, 'items' => []], 'enabled' => true],
        ['difficulty' => 'easy', 'goal' => 'hatch-eggs', 'description' => 'Hatch {target} egg|Hatch {target} eggs', 'target' => [1, 1], 'parameters' => [], 'reward' => ['money' => 2000, 'items' => []], 'enabled' => true],
    ]]);
});

it('redirects guests to login', function () {
    post(route('missions.web.reroll', UserMission::factory()->create()))
        ->assertRedirectToRoute('auth.web.login.create');
});

it("gives 404 for another player's mission", function () {
    $mission = UserMission::factory()->create(['difficulty' => MissionDifficulty::EASY]);

    actingAs(User::factory()->create())
        ->post(route('missions.web.reroll', $mission))
        ->assertNotFound();

    expect($mission->fresh()?->goal)->toBe(MissionGoal::CATCH_POKEMON);
});

it('rerolls the mission and names the new one', function () {
    $user    = User::factory()->create();
    $mission = UserMission::factory()->for($user)->create(['difficulty' => MissionDifficulty::EASY, 'goal' => MissionGoal::CATCH_POKEMON]);

    actingAs($user)
        ->from(route('missions.web.index'))
        ->post(route('missions.web.reroll', $mission))
        ->assertRedirect(route('missions.web.index'))
        ->assertInertiaFlash('toast.type', 'success')
        ->assertInertiaFlash('toast.title', 'Mission rerolled')
        ->assertInertiaFlash('toast.message', 'Your new mission: Hatch 1 egg.');

    expect($mission->fresh()?->goal)->toBe(MissionGoal::HATCH_EGGS);
});

it('warns when today\'s reroll is used', function () {
    $user    = User::factory()->create(['last_reroll_on' => today()]);
    $mission = UserMission::factory()->for($user)->create(['difficulty' => MissionDifficulty::EASY, 'goal' => MissionGoal::CATCH_POKEMON]);

    actingAs($user)
        ->from(route('missions.web.index'))
        ->post(route('missions.web.reroll', $mission))
        ->assertRedirect(route('missions.web.index'))
        ->assertInertiaFlash('toast.type', 'warning')
        ->assertInertiaFlash('toast.message', "You've already used today's reroll. You get a new one tomorrow.");

    expect($mission->fresh()?->goal)->toBe(MissionGoal::CATCH_POKEMON);
});
