<?php

declare(strict_types=1);

namespace App\Trading\Actions;

use App\Trading\Exceptions\OfferNotPendingException;
use App\Trading\Notifications\OfferDeclined;
use Illuminate\Support\Facades\DB;
use Shared\Enums\OfferStatus;
use Shared\Models\TradeOffer;

final class DeclineOfferAction
{
    private TradeOffer $offer;

    public function handle(TradeOffer $offer): void
    {
        $this->offer = $offer;

        DB::transaction(function (): void {
            $this->lockOffer();

            $this->ensureOfferIsPending();

            new ReleaseOfferAction()->handle($this->offer, OfferStatus::DECLINED);
        });

        $this->offer->user->notify(new OfferDeclined($this->offer));
    }

    private function lockOffer(): void
    {
        $this->offer = TradeOffer::query()->whereKey($this->offer->id)->lockForUpdate()->firstOrFail();
    }

    private function ensureOfferIsPending(): void
    {
        throw_if($this->offer->status !== OfferStatus::PENDING, OfferNotPendingException::class);
    }
}
