<?php

declare(strict_types=1);

namespace App\Trading\Actions;

use App\BattleTower\Queries\ActiveTowerRunQuery;
use App\Inventory\Actions\RemoveInventoryItemAction;
use App\Pokemon\Exceptions\PartyCannotBeEmptyException;
use App\Trading\Enums\UntradeableReason;
use App\Trading\Exceptions\EmptyOfferException;
use App\Trading\Exceptions\ListingNotOpenException;
use App\Trading\Exceptions\OfferAlreadyMadeException;
use App\Trading\Exceptions\OfferTooLargeException;
use App\Trading\Exceptions\OwnListingOfferException;
use App\Trading\Exceptions\PokemonNotTradeableException;
use App\Trading\Mechanics\TradeabilityChecker;
use App\Trading\Notifications\OfferReceived;
use App\Trading\ValueObjects\OfferedItem;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Shared\Enums\InventoryItemType;
use Shared\Enums\ListingStatus;
use Shared\Enums\OfferStatus;
use Shared\Models\Battle;
use Shared\Models\Pokemon;
use Shared\Models\TowerRun;
use Shared\Models\TradeListing;
use Shared\Models\TradeOffer;
use Shared\Models\User;

final class MakeOfferAction
{
    private User $user;

    private TradeListing $listing;

    /** @var list<string> */
    private array $pokemonIds;

    /** @var list<OfferedItem> */
    private array $items;

    /** @var EloquentCollection<int, Pokemon> */
    private EloquentCollection $offeredPokemon;

    private ?Battle $ongoingBattle = null;

    private ?TowerRun $activeTowerRun = null;

    /**
     * @param  list<string>  $pokemonIds
     * @param  list<OfferedItem>  $items
     */
    public function handle(User $user, TradeListing $listing, array $pokemonIds, array $items): TradeOffer
    {
        $this->user       = $user;
        $this->listing    = $listing;
        $this->pokemonIds = $pokemonIds;
        $this->items      = $items;

        $this->ensureNoPokemonOrItemIsRepeated();

        $offer = DB::transaction(function (): TradeOffer {
            $this->lockListing();
            $this->lockUser();

            $this->loadOfferedPokemon();
            $this->loadOngoingBattle();
            $this->loadActiveTowerRun();

            $this->ensureListingIsNotOwn();
            $this->ensureListingIsOpen();
            $this->ensureNoPendingOfferIsMade();
            $this->ensureOfferIsNotEmpty();
            $this->ensureOfferFitsTheLimits();
            $this->ensureEveryPokemonIsTheUsers();
            $this->ensureEveryPokemonIsTradeable();
            $this->ensurePartyKeepsAPokemon();

            $offer = TradeOffer::query()->create([
                'trade_listing_id' => $this->listing->id,
                'user_id'          => $this->user->id,
                'status'           => OfferStatus::PENDING,
            ]);

            $this->putPokemonOnHold($offer);
            $this->setItemsAside($offer);

            return $offer;
        });

        $this->listing->user->notify(new OfferReceived($offer));

        return $offer;
    }

    private function lockListing(): void
    {
        $this->listing = TradeListing::query()->whereKey($this->listing->id)->lockForUpdate()->firstOrFail();
    }

    private function lockUser(): void
    {
        $this->user = User::query()->whereKey($this->user->id)->lockForUpdate()->firstOrFail();
    }

    private function loadOfferedPokemon(): void
    {
        $this->offeredPokemon = Pokemon::query()->whereKey($this->pokemonIds)->with('species')->get();
    }

    private function loadOngoingBattle(): void
    {
        $this->ongoingBattle = $this->user->battles()->ongoing()->first();
    }

    private function loadActiveTowerRun(): void
    {
        $this->activeTowerRun = new ActiveTowerRunQuery()->handle($this->user)->first();
    }

    private function ensureNoPokemonOrItemIsRepeated(): void
    {
        throw_if(count(array_unique($this->pokemonIds)) !== count($this->pokemonIds), InvalidArgumentException::class, 'An offer cannot hold the same Pokémon twice.');

        $itemKeys = array_map(fn (OfferedItem $offeredItem) => InventoryItemType::fromModel($offeredItem->item)->value . ':' . $offeredItem->item->getKey(), $this->items);

        throw_if(count(array_unique($itemKeys)) !== count($itemKeys), InvalidArgumentException::class, 'An offer cannot hold the same item twice.');
    }

    private function ensureListingIsNotOwn(): void
    {
        throw_if($this->listing->user_id === $this->user->id, OwnListingOfferException::class);
    }

    private function ensureListingIsOpen(): void
    {
        throw_if($this->listing->status !== ListingStatus::OPEN, ListingNotOpenException::class);
    }

    private function ensureNoPendingOfferIsMade(): void
    {
        $hasPendingOffer = $this->listing->offers()->pending()->whereBelongsTo($this->user)->exists();

        throw_if($hasPendingOffer, OfferAlreadyMadeException::class);
    }

    private function ensureOfferIsNotEmpty(): void
    {
        throw_if($this->pokemonIds === [] && $this->items === [], EmptyOfferException::class);
    }

    private function ensureOfferFitsTheLimits(): void
    {
        $maxPokemon = (int) config('game.trading.max_offer_pokemon');
        $maxItems   = (int) config('game.trading.max_offer_items');

        throw_if(count($this->pokemonIds) > $maxPokemon || count($this->items) > $maxItems, fn () => new OfferTooLargeException($maxPokemon, $maxItems));
    }

    private function ensureEveryPokemonIsTheUsers(): void
    {
        $ownedIds   = $this->offeredPokemon->where('user_id', $this->user->id)->modelKeys();
        $missingIds = array_diff($this->pokemonIds, $ownedIds);

        throw_if($missingIds !== [], InvalidArgumentException::class, sprintf('Pokémon [%s] do not belong to the player.', implode(', ', $missingIds)));
    }

    private function ensureEveryPokemonIsTradeable(): void
    {
        $checker = new TradeabilityChecker;

        foreach ($this->offeredPokemon as $pokemon) {
            $reason = $checker->check($pokemon, $this->ongoingBattle, $this->activeTowerRun);

            throw_if($reason instanceof UntradeableReason, fn () => new PokemonNotTradeableException($pokemon->getDisplayName(), $reason));
        }
    }

    private function ensurePartyKeepsAPokemon(): void
    {
        $offeredPartyCount = $this->offeredPokemon->where('in_party', true)->count();

        throw_if($offeredPartyCount > 0 && $this->user->pokemon()->inParty()->count() <= $offeredPartyCount, PartyCannotBeEmptyException::class);
    }

    private function putPokemonOnHold(TradeOffer $offer): void
    {
        if ($this->pokemonIds === []) {
            return;
        }

        $hadPartyPokemon = $this->offeredPokemon->contains('in_party', true);

        Pokemon::query()->whereKey($this->pokemonIds)->update(['in_party' => false, 'party_position' => null, 'is_on_trade_hold' => true]);

        $offer->pokemon()->attach($this->pokemonIds);

        if ($hadPartyPokemon) {
            $this->renumberParty();
        }
    }

    private function renumberParty(): void
    {
        foreach ($this->user->pokemon()->inPartyOrder()->get() as $index => $partyPokemon) {
            $partyPokemon->update(['party_position' => $index + 1]);
        }
    }

    private function setItemsAside(TradeOffer $offer): void
    {
        $removeInventoryItem = new RemoveInventoryItemAction;

        foreach ($this->items as $offeredItem) {
            $removeInventoryItem->handle($this->user, $offeredItem->item, $offeredItem->quantity);

            $offer->items()->create([
                'item_type' => InventoryItemType::fromModel($offeredItem->item),
                'item_id'   => $offeredItem->item->getKey(),
                'quantity'  => $offeredItem->quantity,
            ]);
        }
    }
}
