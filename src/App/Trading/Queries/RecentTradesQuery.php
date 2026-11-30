<?php

declare(strict_types=1);

namespace App\Trading\Queries;

use Illuminate\Database\Eloquent\Builder;
use Shared\Enums\ListingStatus;
use Shared\Models\TradeListing;

final class RecentTradesQuery
{
    /**
     * @return Builder<TradeListing>
     */
    public function handle(): Builder
    {
        return TradeListing::query()
            ->where('status', ListingStatus::TRADED)
            ->with([
                'user:id,name',
                'pokemon.species',
                'acceptedOffer.user:id,name',
                'acceptedOffer.pokemon.species',
                'acceptedOffer.items.item',
            ])
            ->orderByDesc('traded_at')
            ->orderBy('id');
    }
}
