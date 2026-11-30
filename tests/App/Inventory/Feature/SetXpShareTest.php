<?php

declare(strict_types=1);

use Shared\Models\InventoryItem;
use Shared\Models\SpecialItem;
use Shared\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

it('redirects guests to login', function () {
    post(route('inventory.web.xp-share'), ['isEnabled' => true])
        ->assertRedirectToRoute('auth.web.login.create');
});

it('switches the XP Share on and off', function (bool $isEnabled, string $toastTitle) {
    $user = User::factory()->create(['is_xp_share_enabled' => ! $isEnabled]);

    InventoryItem::factory()->for($user)->specialItem(SpecialItem::factory()->xpShare()->create())->create(['quantity' => 1]);

    actingAs($user)
        ->from(route('inventory.web.index'))
        ->post(route('inventory.web.xp-share'), ['isEnabled' => $isEnabled])
        ->assertRedirect(route('inventory.web.index'))
        ->assertInertiaFlash('toast.type', 'success')
        ->assertInertiaFlash('toast.title', $toastTitle);

    expect($user->fresh()?->is_xp_share_enabled)->toBe($isEnabled);
})->with([
    'on'  => [true, 'XP Share on'],
    'off' => [false, 'XP Share off'],
]);

it('warns a player without the XP Share', function () {
    $user = User::factory()->create(['is_xp_share_enabled' => false]);

    SpecialItem::factory()->xpShare()->create();

    actingAs($user)
        ->from(route('inventory.web.index'))
        ->post(route('inventory.web.xp-share'), ['isEnabled' => true])
        ->assertRedirect(route('inventory.web.index'))
        ->assertInertiaFlash('toast.type', 'warning');

    expect($user->fresh()?->is_xp_share_enabled)->toBeFalse();
});

it('validates the switch', function () {
    actingAs(User::factory()->create())
        ->from(route('inventory.web.index'))
        ->post(route('inventory.web.xp-share'), ['isEnabled' => 'maybe'])
        ->assertSessionHasErrors(['isEnabled']);
});
