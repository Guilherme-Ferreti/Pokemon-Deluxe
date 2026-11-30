<?php

declare(strict_types=1);

use App\Trading\Actions\CreateListingAction;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\User;

use function Pest\Laravel\actingAs;

it("opens a seller's profile from their name on a listing", function () {
    $misty = User::factory()->create(['name' => 'Misty', 'money' => 500]);
    Pokemon::factory()->for($misty)->regular()->inParty()->create(['party_position' => 1]);
    $listing = new CreateListingAction()->handle($misty, Pokemon::factory()->for($misty)->for(Species::factory()->create(['name' => 'Staryu']))->regular()->inBox()->create(), null);

    actingAs(User::factory()->create());

    visit(route('trading.web.listings.show', $listing))
        ->click('@trade-listing-hero__seller-link')
        ->wait(1)
        ->assertSeeIn('@player-header-card__name', 'Misty')
        ->assertPresent("@player-listing-grid__listing-{$listing->id}-card")
        ->assertSeeIn('@player-badges-card__no-badges-text', 'No badges yet.')
        ->assertNoJavascriptErrors();
});

it('opens the own profile from the sidebar', function () {
    actingAs(User::factory()->create(['name' => 'Ash']));

    visit(route('dashboard.web.home'))
        ->click('@sidebar__user-menu-button')
        ->click('@sidebar__profile-link')
        ->wait(1)
        ->assertSeeIn('@player-header-card__name', 'Ash')
        ->assertPresent('@player-header-card__own-profile-indicator')
        ->assertSeeIn('@player-listing-grid__empty-state', 'No active listings.')
        ->assertNoJavascriptErrors();
});
