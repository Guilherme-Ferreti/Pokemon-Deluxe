<?php

declare(strict_types=1);

use App\Trading\Actions\AcceptOfferAction;
use App\Trading\Actions\CancelListingAction;
use App\Trading\Actions\CreateListingAction;
use App\Trading\Actions\DeclineOfferAction;
use App\Trading\Actions\ExpireListingAction;
use App\Trading\Actions\MakeOfferAction;
use App\Trading\Actions\WithdrawOfferAction;
use App\Trading\ValueObjects\OfferedItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Shared\Enums\ListingStatus;
use Shared\Enums\OfferStatus;
use Shared\Models\InventoryItem;
use Shared\Models\Pokemon;
use Shared\Models\SpecialItem;
use Shared\Models\Species;
use Shared\Models\TradeListing;
use Shared\Models\TradeOffer;
use Shared\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\travel;

beforeEach(function () {
    Notification::fake();

    $this->stone = SpecialItem::factory()->boostStone()->create(['name' => 'Boost Stone']);
    $this->ash   = tradingPlayer('Ash', 2000);
});

function tradingPlayer(string $name, int $money = 0): User
{
    $player = User::factory()->create(['name' => $name, 'money' => $money]);
    Pokemon::factory()->for($player)->inParty()->create(['party_position' => 1]);

    return $player;
}

function tradeablePokemon(User $owner, string $speciesName, int $level = 10, int $boost = 0): Pokemon
{
    return Pokemon::factory()->for($owner)->for(Species::factory()->create(['name' => $speciesName]))->regular()->inBox()->create(['level' => $level, 'boost' => $boost]);
}

/**
 * @param  list<array{text: string, isStrong: bool}>  $segments
 */
function historySentence(array $segments): string
{
    return implode('', array_map(fn (array $segment) => $segment['isStrong'] ? "**{$segment['text']}**" : $segment['text'], $segments));
}

function listFor(User $seller, string $speciesName): TradeListing
{
    return new CreateListingAction()->handle($seller, tradeablePokemon($seller, $speciesName), null);
}

function offerFor(User $offerer, TradeListing $listing, string $speciesName, ?SpecialItem $stone = null, int $stones = 0): TradeOffer
{
    if ($stone instanceof SpecialItem) {
        InventoryItem::factory()->for($offerer)->specialItem($stone)->create(['quantity' => $stones]);
    }

    return new MakeOfferAction()->handle(
        $offerer,
        $listing,
        [tradeablePokemon($offerer, $speciesName)->id],
        $stone instanceof SpecialItem ? [new OfferedItem($stone, $stones)] : [],
    );
}

it('redirects guests to login', function () {
    get(route('trading.web.mine'))->assertRedirectToRoute('auth.web.login.create');
});

it('lists the open listings with their pending offer count, newest first', function () {
    $older = new CreateListingAction()->handle($this->ash, tradeablePokemon($this->ash, 'Lapras', 50, 12), null);
    offerFor(tradingPlayer('Misty'), $older, 'Onix');
    $declined = offerFor(tradingPlayer('Brock'), $older, 'Geodude');
    new DeclineOfferAction()->handle($declined);
    travel(1)->hours();
    $newer     = listFor($this->ash, 'Gible');
    $cancelled = listFor($this->ash, 'Pidgey');
    new CancelListingAction()->handle($cancelled);
    listFor(tradingPlayer('Gary', 500), 'Eevee');

    actingAs($this->ash)
        ->get(route('trading.web.mine'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Trading/pages/Mine/Index/index')
            ->has('listings', 2)
            ->where('listings.0.id', $newer->id)
            ->where('listings.0.offerCount', 0)
            ->where('listings.1.id', $older->id)
            ->where('listings.1.pokemon.name', 'Lapras')
            ->where('listings.1.pokemon.level', 50)
            ->where('listings.1.pokemon.boost', 12)
            ->where('listings.1.offerCount', 1)
            ->where('listings.1.timeLeft', '6 days'));
});

it('lists the pending offers with their listing and what was offered', function () {
    $misty     = tradingPlayer('Misty', 500);
    $listing   = listFor($misty, 'Scizor');
    $offer     = offerFor($this->ash, $listing, 'Gengar', $this->stone, 3);
    $withdrawn = offerFor($this->ash, listFor(tradingPlayer('Brock', 500), 'Onix'), 'Abra');
    new WithdrawOfferAction()->handle($withdrawn);

    actingAs($this->ash)
        ->get(route('trading.web.mine'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('offers', 1)
            ->where('offers.0', [
                'id'        => $offer->id,
                'listingId' => $listing->id,
                'pokemon'   => [
                    'name'     => 'Scizor',
                    'portrait' => $listing->pokemon->getDisplayPortrait(),
                    'isShiny'  => false,
                    'level'    => 10,
                    'boost'    => 0,
                ],
                'sellerId'   => $misty->id,
                'sellerName' => 'Misty',
                'offered'    => 'Gengar + 3 Boost Stones',
            ])
            ->where('history.0.status', OfferStatus::WITHDRAWN->value)
            ->where('history.0.segments', [
                ['text' => 'You withdrew your offer for ', 'isStrong' => false],
                ['text' => 'Onix', 'isStrong' => true],
            ]));
});

it('tells the history in sentences, newest first', function () {
    $gary   = tradingPlayer('Gary');
    $traded = listFor($this->ash, 'Dragonite');
    new AcceptOfferAction()->handle(offerFor($gary, $traded, 'Lapras', $this->stone, 10));

    travel(1)->hours();
    $erika  = tradingPlayer('Erika', 500);
    $mewtwo = listFor($erika, 'Mewtwo');
    new AcceptOfferAction()->handle(offerFor($this->ash, $mewtwo, 'Alakazam'));

    travel(1)->hours();
    $brock    = tradingPlayer('Brock', 500);
    $declined = offerFor($this->ash, listFor($brock, 'Onix'), 'Abra');
    new DeclineOfferAction()->handle($declined);

    travel(1)->hours();
    $pikachu = listFor($this->ash, 'Pikachu');
    travel(8)->days();
    new ExpireListingAction()->handle($pikachu);

    travel(1)->hours();
    new CancelListingAction()->handle(listFor($this->ash, 'Gible'));

    actingAs($this->ash)
        ->get(route('trading.web.mine'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('history', fn (Collection $history) => $history->map(fn (array $entry) => [$entry['status'], historySentence($entry['segments'])])->all() === [
                [ListingStatus::CANCELLED->value, 'You cancelled your **Gible** listing'],
                [ListingStatus::EXPIRED->value, 'Your **Pikachu** listing expired; the ₽ 500 fee was refunded'],
                [OfferStatus::DECLINED->value, 'Brock declined your offer for **Onix**; your Pokémon and items came back'],
                [OfferStatus::ACCEPTED->value, 'Erika accepted your offer: you got **Mewtwo** for **Alakazam**'],
                [ListingStatus::TRADED->value, 'You traded **Dragonite** to Gary for **Lapras** + 10 Boost Stones'],
            ])
            ->where('history.0.date', now()->format('j M Y')));
});

it('says why an offer came back when the listing ended another way', function (Closure $endListing, string $sentence) {
    $brock   = tradingPlayer('Brock', 500);
    $listing = listFor($brock, 'Onix');
    offerFor($this->ash, $listing, 'Abra');

    $endListing($listing);

    actingAs($this->ash)
        ->get(route('trading.web.mine'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('history.0.status', OfferStatus::DECLINED->value)
            ->where('history.0.segments', fn (Collection $segments) => $segments->pluck('text')->implode('') === $sentence));
})->with([
    'traded to another' => [fn (TradeListing $listing) => new AcceptOfferAction()->handle(offerFor(tradingPlayer('Misty'), $listing, 'Geodude')), 'Brock traded Onix for another offer; your Pokémon and items came back'],
    'cancelled'         => [fn (TradeListing $listing) => new CancelListingAction()->handle($listing), 'Brock cancelled the Onix listing; your Pokémon and items came back'],
    'expired'           => [function (TradeListing $listing): void {
        travel(8)->days();
        new ExpireListingAction()->handle($listing);
    }, 'The Onix listing expired; your Pokémon and items came back'],
]);
