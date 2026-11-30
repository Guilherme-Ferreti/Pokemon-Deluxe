<?php

declare(strict_types=1);

use App\Trading\Actions\AcceptOfferAction;
use App\Trading\Actions\CreateListingAction;
use App\Trading\Actions\MakeOfferAction;
use App\Trading\ValueObjects\OfferedItem;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Shared\Enums\ListingStatus;
use Shared\Enums\OfferStatus;
use Shared\Enums\SpecialItemCategory;
use Shared\Models\InventoryItem;
use Shared\Models\Pokemon;
use Shared\Models\SpecialItem;
use Shared\Models\Species;
use Shared\Models\TradeListing;
use Shared\Models\TradeOffer;
use Shared\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function () {
    Notification::fake();

    $this->seller = User::factory()->create(['name' => 'Ash', 'money' => 500]);
    Pokemon::factory()->for($this->seller)->inParty()->create(['party_position' => 1]);
    $this->gible   = Pokemon::factory()->for($this->seller)->for(Species::factory()->create(['name' => 'Gible']))->regular()->inBox()->withActiveMoves(2)->create();
    $this->listing = new CreateListingAction()->handle($this->seller, $this->gible, 'Dragon types');
});

function offerOn(TradeListing $listing, string $offererName): TradeOffer
{
    $offerer = User::factory()->create(['name' => $offererName]);
    Pokemon::factory()->for($offerer)->inParty()->create(['party_position' => 1]);
    $pokemon = Pokemon::factory()->for($offerer)->regular()->inBox()->create();
    $stone   = SpecialItem::query()->firstWhere('slug', 'boost-stone') ?? SpecialItem::factory()->boostStone()->create(['name' => 'Boost Stone']);
    InventoryItem::factory()->for($offerer)->specialItem($stone)->create(['quantity' => 9]);

    return new MakeOfferAction()->handle($offerer, $listing, [$pokemon->id], [new OfferedItem($stone, 5)]);
}

it('redirects guests to login', function () {
    get(route('trading.web.listings.show', $this->listing))->assertRedirectToRoute('auth.web.login.create');
});

it('shows the listing with the pokemon details to a visitor who can make an offer, without the offers', function () {
    offerOn($this->listing, 'Misty');

    actingAs(User::factory()->create())
        ->get(route('trading.web.listings.show', $this->listing))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Trading/pages/Listing/Show/index')
            ->where('listing.id', $this->listing->id)
            ->where('listing.status', ListingStatus::OPEN->value)
            ->where('listing.pokemon.id', $this->gible->id)
            ->where('listing.pokemon.name', 'Gible')
            ->has('listing.pokemon.activeMoves', 2)
            ->hasAll(['listing.pokemon.stats', 'listing.pokemon.knownMoves', 'listing.pokemon.pokeball'])
            ->where('listing.sellerName', 'Ash')
            ->where('listing.lookingFor', 'Dragon types')
            ->where('listing.isSeller', false)
            ->where('listing.timeLeft', '6 days')
            ->where('offers', [])
            ->where('canMakeOffer', true)
            ->missing('offerablePokemon')
            ->missing('offerableItems'));
});

it('shows the seller every pending offer with the offered pokemon details and items', function () {
    $older = offerOn($this->listing, 'Brock');
    $this->travel(1)->hours();
    $newer          = offerOn($this->listing, 'Misty');
    $offeredPokemon = $newer->pokemon->sole();

    actingAs($this->seller)
        ->get(route('trading.web.listings.show', $this->listing))
        ->assertInertia(fn (Assert $page) => $page
            ->where('listing.isSeller', true)
            ->where('canMakeOffer', false)
            ->where('pendingOfferCount', 2)
            ->has('offers', 2)
            ->where('offers.0.id', $newer->id)
            ->where('offers.0.offererName', 'Misty')
            ->where('offers.0.status', OfferStatus::PENDING->value)
            ->where('offers.0.isOwn', false)
            ->where('offers.0.pokemon.0.id', $offeredPokemon->id)
            ->where('offers.0.pokemon.0.name', $offeredPokemon->getDisplayName())
            ->hasAll(['offers.0.pokemon.0.stats', 'offers.0.pokemon.0.activeMoves', 'offers.0.pokemon.0.knownMoves'])
            ->where('offers.0.items.0.name', 'Boost Stone')
            ->where('offers.0.items.0.quantity', 5)
            ->where('offers.1.id', $older->id));
});

it('shows an offerer only their own offer', function () {
    offerOn($this->listing, 'Brock');
    $own = offerOn($this->listing, 'Misty');

    actingAs($own->user)
        ->get(route('trading.web.listings.show', $this->listing))
        ->assertInertia(fn (Assert $page) => $page
            ->where('canMakeOffer', false)
            ->has('offers', 1)
            ->where('offers.0.id', $own->id)
            ->where('offers.0.isOwn', true));
});

it('shows the accepted offer once traded', function () {
    $accepted = offerOn($this->listing, 'Misty');
    offerOn($this->listing, 'Brock');
    new AcceptOfferAction()->handle($accepted);

    actingAs(User::factory()->create())
        ->get(route('trading.web.listings.show', $this->listing))
        ->assertInertia(fn (Assert $page) => $page
            ->where('listing.status', ListingStatus::TRADED->value)
            ->where('listing.timeLeft', null)
            ->where('listing.tradedTo', 'Misty')
            ->where('listing.tradedOn', now()->format('j M Y'))
            ->where('canMakeOffer', false)
            ->has('offers', 1)
            ->where('offers.0.id', $accepted->id)
            ->where('offers.0.status', OfferStatus::ACCEPTED->value));
});

it('loads the pokemon and items a visitor can offer, leaving out key items', function () {
    $visitor    = User::factory()->create();
    $leader     = Pokemon::factory()->for($visitor)->inParty()->create(['party_position' => 1]);
    $dratini    = Pokemon::factory()->for($visitor)->for(Species::factory()->create(['name' => 'Dratini']))->regular()->inBox()->create();
    $boostStone = SpecialItem::factory()->boostStone()->create(['name' => 'Boost Stone']);
    $stone      = InventoryItem::factory()->for($visitor)->specialItem($boostStone)->create(['quantity' => 37]);
    InventoryItem::factory()->for($visitor)->specialItem(SpecialItem::factory()->create(['category' => SpecialItemCategory::KEY_ITEM]))->create();

    actingAs($visitor)
        ->get(route('trading.web.listings.show', [$this->listing, 'offerableSearch' => 'drat']))
        ->assertInertia(fn (Assert $page) => $page
            ->reloadOnly(['offerablePokemon', 'offerableItems'], fn (Assert $reload) => $reload
                ->has('offerablePokemon', 1)
                ->where('offerablePokemon.0.id', $dratini->id)
                ->where('offerablePokemon.0.untradeableReason', null)
                ->where('offerableItems', [[
                    'inventoryItemId' => $stone->id,
                    'name'            => 'Boost Stone',
                    'sprite'          => $boostStone->sprite,
                    'quantity'        => 37,
                ]])));
});
