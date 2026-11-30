<?php

declare(strict_types=1);

namespace App\Trading\Actions;

use App\Inventory\Actions\AddInventoryItemAction;
use App\Trading\Events\TradeCompleted;
use App\Trading\Exceptions\ListingNotOpenException;
use App\Trading\Exceptions\OfferNotPendingException;
use App\Trading\Exceptions\TradeBoxFullException;
use App\Trading\Notifications\OfferAccepted;
use Illuminate\Support\Facades\DB;
use Shared\Enums\ListingStatus;
use Shared\Enums\OfferStatus;
use Shared\Models\Pokemon;
use Shared\Models\TradeListing;
use Shared\Models\TradeOffer;
use Shared\Models\User;

final class AcceptOfferAction
{
    private TradeOffer $offer;

    private TradeListing $listing;

    private User $seller;

    private User $offerer;

    /** @var list<string> */
    private array $offeredPokemonIds = [];

    public function handle(TradeOffer $offer): void
    {
        $this->offer = $offer;

        DB::transaction(function (): void {
            $this->lockListing();
            $this->lockOffer();
            $this->lockPlayers();

            $this->loadOfferedPokemonIds();

            $this->ensureListingIsOpen();
            $this->ensureOfferIsPending();
            $this->ensureSellerHasBoxRoom();
            $this->ensureOffererHasBoxRoom();

            $this->giveListedPokemonToOfferer();
            $this->giveOfferedPokemonToSeller();
            $this->giveOfferedItemsToSeller();

            $this->listing->update(['status' => ListingStatus::TRADED, 'traded_at' => now()]);
            $this->offer->update(['status' => OfferStatus::ACCEPTED]);

            $this->declineOtherOffers();
        });

        $this->offerer->notify(new OfferAccepted($this->offer));

        TradeCompleted::dispatch($this->listing->id, $this->offer->id, $this->seller->id, $this->offerer->id);
    }

    private function lockListing(): void
    {
        $this->listing = TradeListing::query()->whereKey($this->offer->trade_listing_id)->lockForUpdate()->firstOrFail();
    }

    private function lockOffer(): void
    {
        $this->offer = TradeOffer::query()->whereKey($this->offer->id)->lockForUpdate()->firstOrFail();
    }

    private function lockPlayers(): void
    {
        $players = User::query()
            ->whereKey([$this->listing->user_id, $this->offer->user_id])
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $this->seller  = $players->get($this->listing->user_id) ?? User::query()->findOrFail($this->listing->user_id);
        $this->offerer = $players->get($this->offer->user_id) ?? User::query()->findOrFail($this->offer->user_id);
    }

    private function loadOfferedPokemonIds(): void
    {
        $this->offeredPokemonIds = array_values($this->offer->pokemon()->pluck('pokemon.id')->all());
    }

    private function ensureListingIsOpen(): void
    {
        throw_if($this->listing->status !== ListingStatus::OPEN, ListingNotOpenException::class);
    }

    private function ensureOfferIsPending(): void
    {
        throw_if($this->offer->status !== OfferStatus::PENDING, OfferNotPendingException::class);
    }

    private function ensureSellerHasBoxRoom(): void
    {
        $sellerCountAfter = $this->seller->pokemon()->count() - 1 + count($this->offeredPokemonIds);

        throw_if($sellerCountAfter > (int) config('game.user.max_box_size'), fn () => new TradeBoxFullException('Your'));
    }

    private function ensureOffererHasBoxRoom(): void
    {
        $offererCountAfter = $this->offerer->pokemon()->count() + 1 - count($this->offeredPokemonIds);

        throw_if($offererCountAfter > (int) config('game.user.max_box_size'), fn () => new TradeBoxFullException("{$this->offerer->name}'s"));
    }

    private function giveListedPokemonToOfferer(): void
    {
        Pokemon::query()->whereKey($this->listing->pokemon_id)->update([
            'user_id'          => $this->offerer->id,
            'in_party'         => false,
            'party_position'   => null,
            'is_on_trade_hold' => false,
        ]);
    }

    private function giveOfferedPokemonToSeller(): void
    {
        if ($this->offeredPokemonIds === []) {
            return;
        }

        Pokemon::query()->whereKey($this->offeredPokemonIds)->update([
            'user_id'          => $this->seller->id,
            'in_party'         => false,
            'party_position'   => null,
            'is_on_trade_hold' => false,
        ]);
    }

    private function giveOfferedItemsToSeller(): void
    {
        $addInventoryItem = new AddInventoryItemAction;

        foreach ($this->offer->items()->with('item')->get() as $offerItem) {
            $addInventoryItem->handle($this->seller, $offerItem->item, $offerItem->quantity);
        }
    }

    private function declineOtherOffers(): void
    {
        $declineOffer = new DeclineOfferAction;

        foreach ($this->listing->offers()->pending()->get() as $otherOffer) {
            $declineOffer->handle($otherOffer);
        }
    }
}
