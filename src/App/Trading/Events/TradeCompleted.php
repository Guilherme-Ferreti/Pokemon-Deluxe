<?php

declare(strict_types=1);

namespace App\Trading\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class TradeCompleted implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public string $listingId,
        public string $offerId,
        public string $sellerId,
        public string $offererId,
    ) {}
}
