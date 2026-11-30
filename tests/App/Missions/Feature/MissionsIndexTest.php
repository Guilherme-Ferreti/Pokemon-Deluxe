<?php

declare(strict_types=1);

use Database\Seeders\PokeballSeeder;
use Database\Seeders\SpecialItemSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Shared\Enums\InventoryItemType;
use Shared\Enums\MissionCategory;
use Shared\Enums\MissionDifficulty;
use Shared\Enums\MissionGoal;
use Shared\Enums\MissionKind;
use Shared\Enums\RewardItemPool;
use Shared\Models\Achievement;
use Shared\Models\Move;
use Shared\Models\Pokeball;
use Shared\Models\User;
use Shared\Models\UserMission;
use Shared\ValueObjects\MissionReward;
use Shared\ValueObjects\MissionRewardItem;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\get;
use function Pest\Laravel\seed;

it('redirects guests to login', function () {
    get(route('missions.web.index'))->assertRedirectToRoute('auth.web.login.create');
});

it('loads the missions page with expected structure', function () {
    $user = User::factory()->create(['mission_streak' => 4, 'streak_last_completed_on' => today()->subDay(), 'last_reroll_on' => today()]);

    Pokeball::factory()->create(['slug' => 'great-ball', 'name' => 'Great Ball', 'sprite' => 'https://example.com/great-ball.png']);

    $daily = UserMission::factory()->for($user)->create([
        'difficulty'  => MissionDifficulty::EASY,
        'description' => 'Catch 4 Water Pokémon',
        'goal'        => MissionGoal::CATCH_POKEMON_OF_TYPE,
        'target'      => 4,
        'progress'    => 3,
        'reward'      => new MissionReward(money: 1_500, items: [
            new MissionRewardItem(quantity: 3, itemType: InventoryItemType::POKEBALL, slug: 'great-ball'),
            new MissionRewardItem(quantity: 1, randomPool: RewardItemPool::NORMAL_TM),
        ]),
    ]);

    actingAs($user);

    get(route('missions.web.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Missions/pages/Missions/Index/index')
            ->where('dailies', [[
                'id'          => $daily->id,
                'difficulty'  => 'easy',
                'description' => 'Catch 4 Water Pokémon',
                'progress'    => 3,
                'target'      => 4,
                'isCompleted' => false,
                'isClaimed'   => false,
                'reward'      => [
                    'money' => 1_500,
                    'items' => [
                        ['name' => '3 Great Balls', 'sprite' => 'https://example.com/great-ball.png'],
                        ['name' => 'a random TM', 'sprite' => null],
                    ],
                ],
            ]])
            ->where('streakBonuses', [])
            ->where('achievementGroups', [])
            ->where('resetsAt', today()->addDay()->toIso8601String())
            ->where('streak', 4)
            ->where('streakBonusEvery', 7)
            ->where('isRerollUsed', true)
            ->where('maxStack', 9_999)
        );
});

it('creates today\'s dailies on the first visit', function () {
    seed([PokeballSeeder::class, SpecialItemSeeder::class]);
    Move::factory()->create(['is_z_move' => false, 'is_dynamax_move' => false]);

    actingAs(User::factory()->create());

    get(route('missions.web.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->has('dailies', 3)
            ->where('isRerollUsed', false)
            ->where('streak', 0)
        );

    assertDatabaseCount(UserMission::class, 3);
});

it('lists only the player\'s own unclaimed streak bonuses', function () {
    $user = User::factory()->create();

    UserMission::factory()->for($user)->create();

    $bonus = UserMission::factory()->for($user)->completed()->create([
        'kind'        => MissionKind::STREAK_BONUS,
        'difficulty'  => null,
        'description' => '7-day streak bonus',
        'goal'        => MissionGoal::KEEP_DAILY_STREAK,
        'target'      => 7,
    ]);
    UserMission::factory()->for($user)->claimed()->create(['kind' => MissionKind::STREAK_BONUS, 'difficulty' => null, 'goal' => MissionGoal::KEEP_DAILY_STREAK, 'target' => 7]);
    UserMission::factory()->completed()->create(['kind' => MissionKind::STREAK_BONUS, 'difficulty' => null, 'goal' => MissionGoal::KEEP_DAILY_STREAK, 'target' => 7]);

    actingAs($user);

    get(route('missions.web.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('dailies', 1)
            ->has('streakBonuses', 1)
            ->where('streakBonuses.0.id', $bonus->id)
            ->where('streakBonuses.0.description', '7-day streak bonus')
            ->where('streakBonuses.0.difficulty', null)
        );
});

it('shows a streak of 0 after a missed day', function () {
    $user = User::factory()->create(['mission_streak' => 4, 'streak_last_completed_on' => today()->subDays(2)]);

    UserMission::factory()->for($user)->create();

    actingAs($user);

    get(route('missions.web.index'))
        ->assertInertia(fn (Assert $page) => $page->where('streak', 0));
});

it('groups achievements by category with claimed ones last', function () {
    $user = User::factory()->create();

    UserMission::factory()->for($user)->create();

    $catchTen     = Achievement::factory()->create(['name' => 'Catch 10 Pokémon', 'target' => 10, 'sort_order' => 1]);
    $catchHundred = Achievement::factory()->create(['name' => 'Catch 100 Pokémon', 'target' => 100, 'sort_order' => 2]);
    $catchShiny   = Achievement::factory()->create(['name' => 'Catch a shiny Pokémon', 'goal' => MissionGoal::CATCH_SHINY, 'target' => 1, 'sort_order' => 3]);
    $winTen       = Achievement::factory()->create(['name' => 'Win 10 battles', 'category' => MissionCategory::BATTLING, 'goal' => MissionGoal::WIN_BATTLES, 'target' => 10, 'sort_order' => 4]);

    $claimedCatchTen = UserMission::factory()->for($user)->forAchievement($catchTen)->claimed()->create();
    $catchingHundred = UserMission::factory()->for($user)->forAchievement($catchHundred)->create(['progress' => 37]);
    $caughtShiny     = UserMission::factory()->for($user)->forAchievement($catchShiny)->completed()->create();
    $winningTen      = UserMission::factory()->for($user)->forAchievement($winTen)->create(['progress' => 4]);
    UserMission::factory()->forAchievement($catchTen)->create();

    actingAs($user);

    get(route('missions.web.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('achievementGroups', 2)
            ->where('achievementGroups.0.category', 'catching')
            ->where('achievementGroups.0.label', 'Catching')
            ->where('achievementGroups.0.completedCount', 2)
            ->where('achievementGroups.0.achievements.0.id', $catchingHundred->id)
            ->where('achievementGroups.0.achievements.0.progress', 37)
            ->where('achievementGroups.0.achievements.1.id', $caughtShiny->id)
            ->where('achievementGroups.0.achievements.1.isCompleted', true)
            ->where('achievementGroups.0.achievements.2.id', $claimedCatchTen->id)
            ->where('achievementGroups.0.achievements.2.isClaimed', true)
            ->has('achievementGroups.0.achievements', 3)
            ->where('achievementGroups.1.category', 'battling')
            ->where('achievementGroups.1.label', 'Battling')
            ->where('achievementGroups.1.completedCount', 0)
            ->where('achievementGroups.1.achievements.0.id', $winningTen->id)
            ->has('achievementGroups.1.achievements', 1)
        );
});
