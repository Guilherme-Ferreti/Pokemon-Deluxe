<?php

declare(strict_types=1);

use App\Inventory\Actions\SetXpShareAction;
use App\Inventory\Exceptions\InsufficientInventoryException;
use Shared\Models\InventoryItem;
use Shared\Models\SpecialItem;
use Shared\Models\User;

it('switches the XP Share on and off', function () {
    $user = User::factory()->create(['is_xp_share_enabled' => false]);

    InventoryItem::factory()->for($user)->specialItem(SpecialItem::factory()->xpShare()->create())->create(['quantity' => 1]);

    new SetXpShareAction()->handle($user, true);

    expect($user->fresh()?->is_xp_share_enabled)->toBeTrue();

    new SetXpShareAction()->handle($user, false);

    expect($user->fresh()?->is_xp_share_enabled)->toBeFalse();
});

it('refuses a player without the XP Share', function () {
    $user  = User::factory()->create(['is_xp_share_enabled' => false]);
    $other = User::factory()->create();

    InventoryItem::factory()->for($other)->specialItem(SpecialItem::factory()->xpShare()->create())->create(['quantity' => 1]);

    expect(fn () => new SetXpShareAction()->handle($user, true))
        ->toThrow(InsufficientInventoryException::class, 'Not enough XP Share in inventory to perform this action.')
        ->and($user->fresh()?->is_xp_share_enabled)->toBeFalse();
});
