<?php

declare(strict_types=1);

use Shared\Models\User;

use function Pest\Laravel\actingAs;

it('finds a player as you type and opens their profile', function () {
    $misty = User::factory()->create(['name' => 'Misty']);
    User::factory()->create(['name' => 'Brock']);

    actingAs(User::factory()->create(['name' => 'Ash']));

    visit(route('dashboard.web.home'))
        ->click('Players')
        ->wait(1)
        ->assertSeeIn('@player-list', 'Brock')
        ->fill('search', 'MIS')
        ->wait(1)
        ->assertSeeIn('@player-list', 'Misty')
        ->assertDontSeeIn('@player-list', 'Brock')
        ->fill('search', 'garry')
        ->wait(1)
        ->assertSeeIn('@player-list__empty-state', 'No players named "garry"')
        ->fill('search', 'misty')
        ->wait(1)
        ->click("@player-list__player-{$misty->id}-link")
        ->wait(1)
        ->assertSeeIn('@player-header-card__name', 'Misty')
        ->assertNoJavascriptErrors();
});
