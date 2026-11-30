<?php

declare(strict_types=1);

use Shared\Enums\InventoryItemType;
use Shared\Enums\MissionCategory;
use Shared\Enums\MissionDifficulty;
use Shared\Enums\MissionGoal;
use Shared\Models\Achievement;
use Shared\Models\InventoryItem;
use Shared\Models\Pokeball;
use Shared\Models\User;
use Shared\Models\UserMission;
use Shared\ValueObjects\MissionReward;
use Shared\ValueObjects\MissionRewardItem;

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
        ->click('@missions-all-done-card__see-achievements-button')
        ->assertQueryStringHas('tab', 'achievements')
        ->assertNoJavascriptErrors();
});

it('claims a finished mission', function () {
    $user    = User::factory()->withMoney(0)->create();
    $mission = UserMission::factory()->for($user)->completed()->create(['difficulty' => MissionDifficulty::EASY, 'reward' => new MissionReward(money: 1_000)]);
    UserMission::factory()->for($user)->create(['difficulty' => MissionDifficulty::MEDIUM]);

    actingAs($user);

    visit(route('missions.web.index'))
        ->click("@mission-{$mission->id}-claim-button")
        ->wait(1)
        ->assertSee('You got ₽ 1,000.')
        ->assertSeeIn("@mission-{$mission->id}-card", 'Claimed ✓')
        ->assertNoJavascriptErrors();

    expect($user->fresh()?->money)->toBe(1_000);
});

it('asks before claiming a reward that won\'t fit', function () {
    config(['game.inventory.max_stack' => 10]);

    $user      = User::factory()->withMoney(0)->create();
    $pokeball  = Pokeball::factory()->create(['slug' => 'poke-ball', 'name' => 'Poké Ball']);
    $pokeballs = InventoryItem::factory()->for($user)->pokeball($pokeball)->create(['quantity' => 8]);
    $mission   = UserMission::factory()->for($user)->completed()->create(['difficulty' => MissionDifficulty::EASY, 'reward' => new MissionReward(items: [
        new MissionRewardItem(quantity: 5, itemType: InventoryItemType::POKEBALL, slug: 'poke-ball'),
    ])]);
    UserMission::factory()->for($user)->create(['difficulty' => MissionDifficulty::MEDIUM]);

    actingAs($user);

    visit(route('missions.web.index'))
        ->click("@mission-{$mission->id}-claim-button")
        ->wait(1)
        ->assertSeeIn("@mission-{$mission->id}-claim-button__overflow-dialog", '3 Poké Balls')
        ->click("@mission-{$mission->id}-claim-button__claim-anyway-button")
        ->wait(1)
        ->assertSeeIn("@mission-{$mission->id}-card", 'Claimed ✓')
        ->assertNoJavascriptErrors();

    expect($pokeballs->fresh()?->quantity)->toBe(10);
});

it('rerolls a daily', function () {
    config(['missions.daily_templates' => [
        ['difficulty' => 'easy', 'goal' => 'catch-pokemon', 'description' => 'Catch {target} Pokémon', 'target' => [5, 5], 'parameters' => [], 'reward' => ['money' => 1000, 'items' => []], 'enabled' => true],
        ['difficulty' => 'easy', 'goal' => 'hatch-eggs', 'description' => 'Hatch {target} egg|Hatch {target} eggs', 'target' => [1, 1], 'parameters' => [], 'reward' => ['money' => 2000, 'items' => []], 'enabled' => true],
    ]]);

    $user    = User::factory()->create();
    $mission = UserMission::factory()->for($user)->create(['difficulty' => MissionDifficulty::EASY, 'goal' => MissionGoal::CATCH_POKEMON, 'description' => 'Catch 5 Pokémon']);

    actingAs($user);

    visit(route('missions.web.index'))
        ->click("@mission-{$mission->id}-reroll-button")
        ->wait(1)
        ->assertSee('Your new mission: Hatch 1 egg.')
        ->assertSeeIn("@mission-{$mission->id}-card", 'Hatch 1 egg')
        ->assertNoJavascriptErrors();

    expect($user->fresh()?->last_reroll_on?->isToday())->toBeTrue();
});

it('disables rerolling once today\'s reroll is used', function () {
    $user    = User::factory()->create(['last_reroll_on' => today()]);
    $mission = UserMission::factory()->for($user)->create(['difficulty' => MissionDifficulty::EASY]);

    actingAs($user);

    visit(route('missions.web.index'))
        ->assertAttribute("@mission-{$mission->id}-reroll-button", 'disabled', '')
        ->assertNoJavascriptErrors();
});

it('lists achievements by category and claims one', function () {
    $user = User::factory()->withMoney(0)->create();

    UserMission::factory()->for($user)->create(['difficulty' => MissionDifficulty::EASY]);

    $catchHundred = Achievement::factory()->create(['name' => 'Catch 100 Pokémon', 'target' => 100, 'sort_order' => 1]);
    $catchShiny   = Achievement::factory()->create(['name' => 'Catch a shiny Pokémon', 'goal' => MissionGoal::CATCH_SHINY, 'target' => 1, 'sort_order' => 2, 'reward' => new MissionReward(money: 5_000)]);
    $winTen       = Achievement::factory()->create(['name' => 'Win 10 battles', 'category' => MissionCategory::BATTLING, 'goal' => MissionGoal::WIN_BATTLES, 'target' => 10, 'sort_order' => 3]);

    UserMission::factory()->for($user)->forAchievement($catchHundred)->create(['progress' => 37]);
    $caughtShiny = UserMission::factory()->for($user)->forAchievement($catchShiny)->completed()->create();
    UserMission::factory()->for($user)->forAchievement($winTen)->create(['progress' => 4]);

    actingAs($user);

    visit(route('missions.web.index'))
        ->assertSeeIn('@missions-tabs__achievements-button', '1')
        ->click('@missions-tabs__achievements-button')
        ->assertSeeIn('@mission-achievement-catching-group', 'Catch 100 Pokémon')
        ->assertSeeIn('@mission-achievement-catching-group__count-indicator', '1 / 2')
        ->assertSeeIn('@mission-achievement-battling-group', 'Win 10 battles')
        ->click("@mission-{$caughtShiny->id}-claim-button")
        ->wait(1)
        ->assertSee('You got ₽ 5,000.')
        ->assertSeeIn("@mission-{$caughtShiny->id}-row", 'Claimed ✓ · ₽ 5,000')
        ->assertQueryStringHas('tab', 'achievements')
        ->assertNoJavascriptErrors();

    expect($user->fresh()?->money)->toBe(5_000);
});

it('marks the missions link while a reward is waiting', function () {
    $user    = User::factory()->withMoney(0)->create();
    $mission = UserMission::factory()->for($user)->completed()->create(['difficulty' => MissionDifficulty::EASY, 'reward' => new MissionReward(money: 1_000)]);
    UserMission::factory()->for($user)->create(['difficulty' => MissionDifficulty::MEDIUM]);

    actingAs($user);

    visit(route('missions.web.index'))
        ->assertPresent('@app-nav-link__missions-1-claimable-indicator')
        ->click("@mission-{$mission->id}-claim-button")
        ->wait(1)
        ->assertMissing('@app-nav-link__missions-1-claimable-indicator')
        ->assertNoJavascriptErrors();
});
