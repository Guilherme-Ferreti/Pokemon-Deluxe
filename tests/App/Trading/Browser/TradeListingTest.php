<?php

declare(strict_types=1);

use App\Trading\Actions\CreateListingAction;
use App\Trading\Actions\MakeOfferAction;
use App\Trading\ValueObjects\OfferedItem;
use Shared\Enums\ListingStatus;
use Shared\Enums\OfferStatus;
use Shared\Models\InventoryItem;
use Shared\Models\Pokemon;
use Shared\Models\SpecialItem;
use Shared\Models\Species;
use Shared\Models\TradeOffer;
use Shared\Models\User;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->seller = User::factory()->create(['name' => 'Ash', 'money' => 500]);
    Pokemon::factory()->for($this->seller)->inParty()->create(['party_position' => 1]);
    $gible         = Pokemon::factory()->for($this->seller)->for(Species::factory()->create(['name' => 'Gible']))->regular()->inBox()->create();
    $this->listing = new CreateListingAction()->handle($this->seller, $gible, 'Dragon types');

    $this->offerer = User::factory()->create(['name' => 'Misty']);
    Pokemon::factory()->for($this->offerer)->inParty()->create(['party_position' => 1]);
    $this->dratini   = Pokemon::factory()->for($this->offerer)->for(Species::factory()->create(['name' => 'Dratini']))->regular()->inBox()->withActiveMoves(1)->create(['level' => 30, 'boost' => 10]);
    $this->stone     = SpecialItem::factory()->boostStone()->create(['name' => 'Boost Stone']);
    $this->inventory = InventoryItem::factory()->for($this->offerer)->specialItem($this->stone)->create(['quantity' => 9]);
});

it('makes an offer with a pokemon and items', function () {
    actingAs($this->offerer);

    visit(route('trading.web.listings.show', $this->listing))
        ->assertNoSmoke()
        ->click('@trade-offer-dialog__open-button')
        ->wait(1)
        ->click("@trade-offer-dialog__pokemon-{$this->dratini->id}-button")
        ->click('@trade-offer-dialog__items-tab')
        ->click("@trade-offer-dialog__item-{$this->inventory->id}-more-button")
        ->click("@trade-offer-dialog__item-{$this->inventory->id}-more-button")
        ->assertSeeIn('@trade-offer-dialog__summary', 'Dratini (Lv 30, +10) · 2 × Boost Stone')
        ->click('@trade-offer-dialog__send-button')
        ->wait(1)
        ->assertSee('Your offer')
        ->assertSee('Withdraw')
        ->assertNoJavascriptErrors();

    $offer = TradeOffer::query()->sole();

    expect($offer->pokemon->modelKeys())->toBe([$this->dratini->id])
        ->and($offer->items->sole()->quantity)->toBe(2);
});

it('accepts an offer as the seller', function () {
    $offer = new MakeOfferAction()->handle($this->offerer, $this->listing, [$this->dratini->id], [new OfferedItem($this->stone, 5)]);

    actingAs($this->seller);

    visit(route('trading.web.listings.show', $this->listing))
        ->assertSeeIn("@trade-offer-{$offer->id}-card", 'Misty')
        ->click("@trade-offer-{$offer->id}-card__accept-button")
        ->wait(1)
        ->assertSeeIn('@trade-offer-accept-dialog', 'Trade Gible to Misty?')
        ->click('@trade-offer-accept-dialog__trade-button')
        ->wait(1)
        ->assertSeeIn('@trade-listing-hero__status', 'Traded')
        ->assertSeeIn('@trade-listing-hero__meta', 'Traded to Misty')
        ->assertNoJavascriptErrors();

    expect($offer->fresh()->status)->toBe(OfferStatus::ACCEPTED)
        ->and($this->listing->fresh()->status)->toBe(ListingStatus::TRADED);
});

it('opens the details of an offered pokemon', function () {
    $offer = new MakeOfferAction()->handle($this->offerer, $this->listing, [$this->dratini->id], []);

    actingAs($this->seller);

    visit(route('trading.web.listings.show', $this->listing))
        ->click("@trade-offer-{$offer->id}-card__pokemon-{$this->dratini->id}-details-button")
        ->wait(1)
        ->assertSeeIn('@pokemon-details-dialog__name', 'Dratini')
        ->assertNoJavascriptErrors();
});
