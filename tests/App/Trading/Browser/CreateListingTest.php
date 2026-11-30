<?php

declare(strict_types=1);

use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\TradeListing;
use Shared\Models\User;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user = User::factory()->create(['money' => 800]);
    Pokemon::factory()->for($this->user)->inParty()->create(['party_position' => 1]);
    $this->gible  = Pokemon::factory()->for($this->user)->for(Species::factory()->create(['name' => 'Gible']))->regular()->inBox()->create(['level' => 30]);
    $this->locked = Pokemon::factory()->for($this->user)->for(Species::factory()->create(['name' => 'Scizor']))->regular()->inBox()->locked()->create(['level' => 20]);

    actingAs($this->user);
});

it('lists a pokemon from the market', function () {
    visit(route('trading.web.index'))
        ->click('@trade-listing-create-button')
        ->wait(1)
        ->assertSeeIn("@trade-listing-picker-dialog__pokemon-{$this->locked->id}-status", 'Locked')
        ->click("@trade-listing-picker-dialog__pokemon-{$this->gible->id}-button")
        ->wait(1)
        ->assertSeeIn('@trade-listing-details-dialog__name', 'Gible')
        ->click('@trade-listing-details-dialog__back-button')
        ->wait(1)
        ->click("@trade-listing-picker-dialog__pokemon-{$this->gible->id}-button")
        ->wait(1)
        ->type('@trade-listing-details-dialog__looking-for-input', 'Boost stones')
        ->assertSee('12 / 200')
        ->click('@trade-listing-details-dialog__list-button')
        ->wait(1)
        ->assertSee('Gible is on the trade market.')
        ->assertNoJavascriptErrors();

    $listing = TradeListing::query()->sole();

    expect($listing->pokemon_id)->toBe($this->gible->id)
        ->and($listing->looking_for)->toBe('Boost stones');
});
