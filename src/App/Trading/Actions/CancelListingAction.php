<?php

declare(strict_types=1);

namespace App\Trading\Actions;

use App\Trading\Exceptions\ListingNotOpenException;
use Illuminate\Support\Facades\DB;
use Shared\Enums\ListingStatus;
use Shared\Models\Pokemon;
use Shared\Models\TradeListing;

final class CancelListingAction
{
    private TradeListing $listing;

    public function handle(TradeListing $listing): void
    {
        $this->listing = $listing;

        DB::transaction(function (): void {
            $this->lockListing();

            $this->ensureListingIsOpen();

            $this->listing->update(['status' => ListingStatus::CANCELLED]);

            Pokemon::query()->whereKey($this->listing->pokemon_id)->update(['is_on_trade_hold' => false]);

            $this->declinePendingOffers();
        });
    }

    private function lockListing(): void
    {
        $this->listing = TradeListing::query()->whereKey($this->listing->id)->lockForUpdate()->firstOrFail();
    }

    private function ensureListingIsOpen(): void
    {
        throw_if($this->listing->status !== ListingStatus::OPEN, ListingNotOpenException::class);
    }

    private function declinePendingOffers(): void
    {
        $declineOffer = new DeclineOfferAction;

        foreach ($this->listing->offers()->pending()->get() as $offer) {
            $declineOffer->handle($offer);
        }
    }
}
