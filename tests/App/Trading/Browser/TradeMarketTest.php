<?php

declare(strict_types=1);

use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\TradeListing;
use Shared\Models\User;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $ash           = User::factory()->create(['name' => 'Ash']);
    $gible         = Pokemon::factory()->for($ash)->for(Species::factory()->create(['name' => 'Gible']))->shiny()->male()->onTradeHold()->withActiveMoves(2)->create(['level' => 48, 'boost' => 30]);
    $rattata       = Pokemon::factory()->for($ash)->for(Species::factory()->create(['name' => 'Rattata']))->regular()->onTradeHold()->create(['level' => 5, 'boost' => 0]);
    $this->gible   = TradeListing::factory()->for($ash)->for($gible)->create();
    $this->rattata = TradeListing::factory()->for($ash)->for($rattata)->create();

    actingAs(User::factory()->create());
});

it('opens the details of a listed pokemon from its card', function () {
    visit(route('trading.web.index'))
        ->assertNoSmoke()
        ->assertSeeIn("@trade-listing-{$this->gible->id}-card__name", 'Shiny Gible')
        ->assertSeeIn("@trade-listing-{$this->gible->id}-card__meta", '0 offers')
        ->click("@trade-listing-{$this->gible->id}-card__details-button")
        ->wait(1)
        ->assertSeeIn('@pokemon-details-dialog__name', 'Shiny Gible')
        ->assertSeeIn('@pokemon-details-dialog__catch-text', 'Caught in a')
        ->assertNoJavascriptErrors();
});

it('filters the market and removes a filter from its chip', function () {
    visit(route('trading.web.index'))
        ->click('@search-filters-dialog__open-filters-button')
        ->click('Shiny only')
        ->click('@search-filters-dialog__apply-filters-button')
        ->wait(1)
        ->assertPresent("@trade-listing-{$this->gible->id}-card")
        ->assertNotPresent("@trade-listing-{$this->rattata->id}-card")
        ->click('@trade-listing-search-form__remove-shiny-button')
        ->wait(1)
        ->assertPresent("@trade-listing-{$this->rattata->id}-card")
        ->assertNoJavascriptErrors();
});

it('says when no listing matches the filters', function () {
    visit(route('trading.web.index', ['search' => 'mewtwo']))
        ->assertSeeIn('@trade-listing-grid__no-match-empty-state', 'No listings match')
        ->click('@trade-listing-grid__clear-filters-link')
        ->wait(1)
        ->assertPresent("@trade-listing-{$this->gible->id}-card")
        ->assertNoJavascriptErrors();
});
