<?php

declare(strict_types=1);

namespace App\Trading\Queries;

use App\Trading\Filters\SearchTradeListingsFilters;
use Illuminate\Database\Eloquent\Builder;
use Shared\Enums\OfferStatus;
use Shared\Helpers\PokemonDetailsHelper;
use Shared\Models\TradeListing;

final class SearchTradeListingsQuery
{
    /**
     * @return Builder<TradeListing>
     */
    public function handle(SearchTradeListingsFilters $filters): Builder
    {
        return TradeListing::query()
            ->open()
            ->where('trade_listings.expires_at', '>', now())
            ->join('pokemon', 'pokemon.id', '=', 'trade_listings.pokemon_id')
            ->join('species', 'species.id', '=', 'pokemon.species_id')
            ->select('trade_listings.*')
            ->when($filters->search !== null, fn (Builder $query) => $query->whereLike('species.name', "%{$filters->search}%"))
            ->when($filters->types !== [], function (Builder $query) use ($filters): void {
                foreach ($filters->types as $type) {
                    $query->whereJsonContains('species.types', $type->value);
                }
            })
            ->when($filters->isShiny, fn (Builder $query) => $query->where('pokemon.is_shiny', true))
            ->when($filters->minBoost !== null, fn (Builder $query) => $query->where('pokemon.boost', '>=', $filters->minBoost))
            ->when($filters->minLevel !== null, fn (Builder $query) => $query->where('pokemon.level', '>=', $filters->minLevel))
            ->with([
                'user:id,name',
                ...array_map(fn (string $relation) => "pokemon.{$relation}", PokemonDetailsHelper::RELATIONS),
            ])
            ->withCount(['offers as pending_offers_count' => fn (Builder $query) => $query->where('status', OfferStatus::PENDING)])
            ->orderByDesc('trade_listings.created_at')
            ->orderBy('trade_listings.id');
    }
}
