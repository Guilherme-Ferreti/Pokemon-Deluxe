<?php

declare(strict_types=1);

use App\Trading\Actions\ReleaseOfferAction;
use Shared\Enums\OfferStatus;
use Shared\Models\TradeOffer;

it('only releases an offer that is declined or withdrawn', function (OfferStatus $status) {
    new ReleaseOfferAction()->handle(TradeOffer::factory()->create(), $status);
})->with([OfferStatus::PENDING, OfferStatus::ACCEPTED])->throws(InvalidArgumentException::class);
