<?php

declare(strict_types=1);

use App\Missions\Actions\ClaimMissionAction;
use App\Missions\Exceptions\MissionNotClaimableException;
use App\Missions\Exceptions\RewardOverflowException;
use Shared\Enums\InventoryItemType;
use Shared\Models\InventoryItem;
use Shared\Models\Pokeball;
use Shared\Models\User;
use Shared\Models\UserMission;
use Shared\ValueObjects\MissionReward;
use Shared\ValueObjects\MissionRewardItem;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

it('gives the reward once, marks the mission claimed and returns what was given', function () {
    $user     = User::factory()->withMoney(500)->create();
    $pokeball = Pokeball::factory()->create();
    $reward   = new MissionReward(money: 1_000, items: [
        new MissionRewardItem(quantity: 5, itemType: InventoryItemType::POKEBALL, slug: $pokeball->slug),
    ]);
    $mission = UserMission::factory()->for($user)->completed()->create(['reward' => $reward]);

    $givenReward = new ClaimMissionAction()->handle($mission);

    expect(fn () => new ClaimMissionAction()->handle($mission))
        ->toThrow(MissionNotClaimableException::class, 'This reward was already claimed.');

    assertDatabaseCount(InventoryItem::class, 1);
    assertDatabaseHas(InventoryItem::class, ['user_id' => $user->id, 'item_id' => $pokeball->id, 'quantity' => 5]);

    expect($givenReward->equals($reward))->toBeTrue()
        ->and($user->fresh()->money)->toBe(1_500)
        ->and($mission->fresh()?->claimed_at)->not->toBeNull();
});

it('refuses a mission that is not completed', function () {
    $user    = User::factory()->withMoney(500)->create();
    $mission = UserMission::factory()->for($user)->create(['reward' => new MissionReward(money: 1_000)]);

    expect(fn () => new ClaimMissionAction()->handle($mission))
        ->toThrow(MissionNotClaimableException::class, 'Finish this mission before claiming its reward.')
        ->and($user->fresh()->money)->toBe(500)
        ->and($mission->fresh()?->claimed_at)->toBeNull();
});

it('refuses an overflowing reward unless the overflow is accepted', function () {
    config(['game.inventory.max_stack' => 10]);

    $user      = User::factory()->withMoney(500)->create();
    $pokeball  = Pokeball::factory()->create();
    $pokeballs = InventoryItem::factory()->for($user)->pokeball($pokeball)->create(['quantity' => 8]);
    $mission   = UserMission::factory()->for($user)->completed()->create(['reward' => new MissionReward(money: 1_000, items: [
        new MissionRewardItem(quantity: 5, itemType: InventoryItemType::POKEBALL, slug: $pokeball->slug),
    ])]);

    expect(fn () => new ClaimMissionAction()->handle($mission))->toThrow(RewardOverflowException::class)
        ->and($user->fresh()->money)->toBe(500)
        ->and($pokeballs->fresh()->quantity)->toBe(8)
        ->and($mission->fresh()?->claimed_at)->toBeNull();

    new ClaimMissionAction()->handle($mission, acceptOverflow: true);

    assertDatabaseCount(InventoryItem::class, 1);

    expect($user->fresh()->money)->toBe(1_500)
        ->and($pokeballs->fresh()->quantity)->toBe(10)
        ->and($mission->fresh()?->claimed_at)->not->toBeNull();
});
