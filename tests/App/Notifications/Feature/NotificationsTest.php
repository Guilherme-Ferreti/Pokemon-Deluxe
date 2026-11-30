<?php

declare(strict_types=1);

use App\Trading\Notifications\ListingExpired;
use Inertia\Testing\AssertableInertia as Assert;
use Shared\Base\GameNotification;
use Shared\Models\TradeListing;
use Shared\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\travel;

function notifyMissionsReady(User $user): void
{
    $user->notify(new class extends GameNotification
    {
        public function message(): string
        {
            return 'A mission reward is ready';
        }

        public function routeName(): string
        {
            return 'missions.web.index';
        }
    });
}

it('shares the unread notification count of the current player', function () {
    $user = User::factory()->create();
    notifyMissionsReady($user);
    notifyMissionsReady($user);
    $user->notifications()->first()?->markAsRead();
    notifyMissionsReady(User::factory()->create());

    actingAs($user)
        ->get(route('dashboard.web.home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('notifications.unreadCount', 1));
});

it('lists the latest notifications first with their message, link and read state', function () {
    $user    = User::factory()->create();
    $listing = TradeListing::factory()->for($user)->create(['fee' => 500]);

    $user->notify(new ListingExpired($listing));
    travel(1)->hours();
    notifyMissionsReady($user);
    $user->notifications()->latest()->first()?->markAsRead();
    notifyMissionsReady(User::factory()->create());

    actingAs($user)
        ->get(route('notifications.web.index'))
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.message', 'A mission reward is ready')
        ->assertJsonPath('0.url', route('missions.web.index'))
        ->assertJsonPath('0.isRead', true)
        ->assertJsonPath('0.timeAgo', 'just now')
        ->assertJsonPath('1.message', "Your {$listing->pokemon->getDisplayName()} listing expired. ₽ 500 refunded.")
        ->assertJsonPath('1.url', route('trading.web.mine', ['tab' => 'history']))
        ->assertJsonPath('1.isRead', false)
        ->assertJsonPath('1.timeAgo', '1 hour ago');
});

it('lists at most the latest 20 notifications', function () {
    $user = User::factory()->create();

    foreach (range(1, 21) as $ignored) {
        notifyMissionsReady($user);
    }

    actingAs($user)
        ->get(route('notifications.web.index'))
        ->assertJsonCount(20);
});

it('marks every notification of the current player as read', function () {
    $user  = User::factory()->create();
    $other = User::factory()->create();
    notifyMissionsReady($user);
    notifyMissionsReady($user);
    notifyMissionsReady($other);

    actingAs($user)
        ->from(route('missions.web.index'))
        ->post(route('notifications.web.read'))
        ->assertRedirect(route('missions.web.index'));

    expect($user->unreadNotifications()->count())->toBe(0)
        ->and($other->unreadNotifications()->count())->toBe(1);
});

it('sends guests to the login page', function () {
    get(route('notifications.web.index'))->assertRedirect(route('auth.web.login.create'));
    post(route('notifications.web.read'))->assertRedirect(route('auth.web.login.create'));
});
