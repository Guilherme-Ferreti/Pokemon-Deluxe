<?php

declare(strict_types=1);

use Shared\Enums\InventoryItemType;
use Shared\Models\InventoryItem;
use Shared\Models\Pokeball;
use Shared\Models\User;
use Shared\Models\UserMission;
use Shared\ValueObjects\MissionReward;
use Shared\ValueObjects\MissionRewardItem;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\post;

it('redirects guests to login', function () {
    post(route('missions.web.claim', UserMission::factory()->completed()->create()))
        ->assertRedirectToRoute('auth.web.login.create');
});

it("gives 404 for another player's mission", function () {
    $mission = UserMission::factory()->completed()->create();

    actingAs(User::factory()->create())
        ->post(route('missions.web.claim', $mission))
        ->assertNotFound();

    expect($mission->fresh()?->claimed_at)->toBeNull();
});

it('claims the reward and says what was given', function () {
    $user     = User::factory()->withMoney(0)->create();
    $pokeball = Pokeball::factory()->create(['slug' => 'poke-ball', 'name' => 'Poké Ball']);
    $mission  = UserMission::factory()->for($user)->completed()->create(['reward' => new MissionReward(money: 1_000, items: [
        new MissionRewardItem(quantity: 5, itemType: InventoryItemType::POKEBALL, slug: 'poke-ball'),
    ])]);

    actingAs($user)
        ->from(route('missions.web.index'))
        ->post(route('missions.web.claim', $mission))
        ->assertRedirect(route('missions.web.index'))
        ->assertInertiaFlash('toast.type', 'success')
        ->assertInertiaFlash('toast.title', 'Reward claimed')
        ->assertInertiaFlash('toast.message', 'You got ₽ 1,000 and 5 Poké Balls.');

    assertDatabaseCount(InventoryItem::class, 1);

    expect($user->fresh()?->money)->toBe(1_000)
        ->and($mission->fresh()?->claimed_at)->not->toBeNull()
        ->and(InventoryItem::query()->sole()->item_id)->toBe($pokeball->id);
});

it('warns when the mission is not completed', function () {
    $user    = User::factory()->withMoney(0)->create();
    $mission = UserMission::factory()->for($user)->create(['reward' => new MissionReward(money: 1_000)]);

    actingAs($user)
        ->from(route('missions.web.index'))
        ->post(route('missions.web.claim', $mission))
        ->assertRedirect(route('missions.web.index'))
        ->assertInertiaFlash('toast.type', 'warning')
        ->assertInertiaFlash('toast.message', 'Finish this mission before claiming its reward.');

    expect($user->fresh()?->money)->toBe(0);
});

it('asks before claiming a reward that won\'t fit, then claims it when accepted', function () {
    config(['game.inventory.max_stack' => 10]);

    $user      = User::factory()->withMoney(0)->create();
    $pokeball  = Pokeball::factory()->create(['slug' => 'poke-ball', 'name' => 'Poké Ball']);
    $pokeballs = InventoryItem::factory()->for($user)->pokeball($pokeball)->create(['quantity' => 8]);
    $mission   = UserMission::factory()->for($user)->completed()->create(['reward' => new MissionReward(money: 1_000, items: [
        new MissionRewardItem(quantity: 5, itemType: InventoryItemType::POKEBALL, slug: 'poke-ball'),
    ])]);

    actingAs($user)
        ->from(route('missions.web.index'))
        ->post(route('missions.web.claim', $mission))
        ->assertRedirect(route('missions.web.index'))
        ->assertInertiaFlash('rewardOverflow.missionId', $mission->id)
        ->assertInertiaFlash('rewardOverflow.overflowingItems', ['3 Poké Balls']);

    expect($mission->fresh()?->claimed_at)->toBeNull()
        ->and($pokeballs->fresh()?->quantity)->toBe(8);

    actingAs($user)
        ->from(route('missions.web.index'))
        ->post(route('missions.web.claim', $mission), ['acceptOverflow' => true])
        ->assertInertiaFlash('toast.title', 'Reward claimed');

    expect($mission->fresh()?->claimed_at)->not->toBeNull()
        ->and($pokeballs->fresh()?->quantity)->toBe(10)
        ->and($user->fresh()?->money)->toBe(1_000);
});

it('validates the overflow answer', function () {
    $user    = User::factory()->create();
    $mission = UserMission::factory()->for($user)->completed()->create();

    actingAs($user)
        ->from(route('missions.web.index'))
        ->post(route('missions.web.claim', $mission), ['acceptOverflow' => 'maybe'])
        ->assertSessionHasErrors(['acceptOverflow']);
});
