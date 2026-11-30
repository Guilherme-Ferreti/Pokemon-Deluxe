<?php

declare(strict_types=1);

namespace App\Trading\Actions;

use App\Economy\Actions\AddMoneyAction;
use App\Trading\Exceptions\ListingNotOpenException;
use App\Trading\Notifications\ListingExpired;
use Illuminate\Support\Facades\DB;
use LogicException;
use Shared\Enums\ListingStatus;
use Shared\Models\Pokemon;
use Shared\Models\TradeListing;

final class ExpireListingAction
{
    private TradeListing $listing;

    public function handle(TradeListing $listing): void
    {
        $this->listing = $listing;

        DB::transaction(function (): void {
            $this->lockListing();

            $this->ensureListingIsOpen();
            $this->ensureListingIsPastItsExpiry();

            $this->listing->update(['status' => ListingStatus::EXPIRED]);

            new AddMoneyAction()->handle($this->listing->user, $this->listing->fee);

            Pokemon::query()->whereKey($this->listing->pokemon_id)->update(['is_on_trade_hold' => false]);

            $this->declinePendingOffers();
        });

        $this->listing->user->notify(new ListingExpired($this->listing));
    }

    private function lockListing(): void
    {
        $this->listing = TradeListing::query()->whereKey($this->listing->id)->lockForUpdate()->firstOrFail();
    }

    private function ensureListingIsOpen(): void
    {
        throw_if($this->listing->status !== ListingStatus::OPEN, ListingNotOpenException::class);
    }

    private function ensureListingIsPastItsExpiry(): void
    {
        throw_if($this->listing->expires_at->isFuture(), LogicException::class, "Listing [{$this->listing->id}] has not expired yet.");
    }

    private function declinePendingOffers(): void
    {
        $declineOffer = new DeclineOfferAction;

        foreach ($this->listing->offers()->pending()->get() as $offer) {
            $declineOffer->handle($offer);
        }
    }
}
