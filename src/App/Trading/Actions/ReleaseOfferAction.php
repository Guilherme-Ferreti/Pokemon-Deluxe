<?php

declare(strict_types=1);

namespace App\Trading\Actions;

use App\Inventory\Actions\AddInventoryItemAction;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Shared\Enums\OfferStatus;
use Shared\Models\TradeOffer;

final class ReleaseOfferAction
{
    private TradeOffer $offer;

    private OfferStatus $closingStatus;

    public function handle(TradeOffer $offer, OfferStatus $closingStatus): void
    {
        $this->offer         = $offer;
        $this->closingStatus = $closingStatus;

        $this->ensureClosingStatusReleases();

        DB::transaction(function (): void {
            $this->offer->load(['user', 'items.item']);

            $this->offer->pokemon()->update(['is_on_trade_hold' => false]);

            $this->returnItems();

            $this->offer->update(['status' => $this->closingStatus]);
        });
    }

    private function ensureClosingStatusReleases(): void
    {
        throw_if(! in_array($this->closingStatus, [OfferStatus::DECLINED, OfferStatus::WITHDRAWN], true), InvalidArgumentException::class, "An offer is only released when it is declined or withdrawn, [{$this->closingStatus->value}] given.");
    }

    private function returnItems(): void
    {
        $addInventoryItem = new AddInventoryItemAction;

        foreach ($this->offer->items as $offerItem) {
            $addInventoryItem->handle($this->offer->user, $offerItem->item, $offerItem->quantity);
        }
    }
}
