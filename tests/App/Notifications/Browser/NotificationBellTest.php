<?php

declare(strict_types=1);

use App\Trading\Notifications\ListingExpired;
use Shared\Models\TradeListing;
use Shared\Models\User;

use function Pest\Laravel\actingAs;

it('lists the notifications under the bell and marks them all as read', function () {
    $user    = User::factory()->create();
    $listing = TradeListing::factory()->for($user)->create(['fee' => 500]);
    $user->notify(new ListingExpired($listing));
    $notification = $user->notifications()->sole();

    actingAs($user);

    visit(route('dashboard.web.home'))
        ->assertNoSmoke()
        ->assertSeeIn('@notification-bell__unread-count', '1')
        ->click('@notification-bell__open-button')
        ->wait(1)
        ->assertSeeIn("@notification-bell__notification-{$notification->id}-item", "Your {$listing->pokemon->getDisplayName()} listing expired. ₽ 500 refunded.")
        ->assertSeeIn("@notification-bell__notification-{$notification->id}-item", 'Unread')
        ->click('@notification-bell__mark-all-read-button')
        ->wait(1)
        ->assertMissing('@notification-bell__unread-count')
        ->assertDontSeeIn("@notification-bell__notification-{$notification->id}-item", 'Unread')
        ->assertNoJavascriptErrors();

    expect($user->unreadNotifications()->count())->toBe(0);
});

it('says when there are no notifications yet', function () {
    actingAs(User::factory()->create());

    visit(route('dashboard.web.home'))
        ->assertMissing('@notification-bell__unread-count')
        ->click('@notification-bell__open-button')
        ->wait(1)
        ->assertSeeIn('@notification-bell__empty-state', 'No notifications yet')
        ->assertNoJavascriptErrors();
});
