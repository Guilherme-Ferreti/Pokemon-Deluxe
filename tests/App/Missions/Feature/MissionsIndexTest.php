<?php

declare(strict_types=1);

use Database\Seeders\PokeballSeeder;
use Database\Seeders\SpecialItemSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Shared\Enums\InventoryItemType;
use Shared\Enums\MissionDifficulty;
use Shared\Enums\MissionGoal;
use Shared\Enums\MissionKind;
use Shared\Enums\RewardItemPool;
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
