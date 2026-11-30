<?php

declare(strict_types=1);

namespace App\Trading\Queries;

use Illuminate\Database\Eloquent\Builder;
use Shared\Models\TradeListing;

final class ExpiredOpenListingsQuery
{
    /**
     * @return Builder<TradeListing>
     */
    public function handle(): Builder
    {
        return TradeListing::query()->open()->where('expires_at', '<=', now());
    }
}
