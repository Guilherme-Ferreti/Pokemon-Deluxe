<?php

declare(strict_types=1);

namespace App\Trading\Http\Web\PageProps;

use App\Trading\Filters\SearchTradeListingsFilters;
use App\Trading\Queries\RecentTradesQuery;
use App\Trading\Queries\SearchTradeListingsQuery;
use App\Trading\Support\TradeCandidateDescriber;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Shared\Helpers\AppHelper;
use Shared\Helpers\ItemHelper;
use Shared\Helpers\PokemonDetailsHelper;
use Shared\Models\Pokemon;
use Shared\Models\TradeListing;
use Shared\Models\TradeOfferItem;

/**
 * @phpstan-type TradedPokemonProp array{name: string, level: int, boost: int, isShiny: bool}
 * @phpstan-type RecentTradeProp array{id: string, sellerName: string, buyerName: string|null, listedPokemon: TradedPokemonProp, offeredPokemon: list<TradedPokemonProp>, offeredItems: list<string>, tradedAgo: string}
 */
final readonly class TradeMarketIndexPageProps implements ProvidesInertiaProperties
{
    /**
     * @return array<string, mixed>
     */
    public function toInertiaProperties(RenderContext $context): array
    {
        $filters = SearchTradeListingsFilters::fromRequest($context->request);

        return [
            'listings'        => fn () => $this->getListingsProp($filters),
            'recentTrades'    => $this->getRecentTradesProp(...),
            'listablePokemon' => Inertia::optional(fn () => new TradeCandidateDescriber()->describePokemon(currentUser(), $this->listableSearch($context->request))),
            'listingRules'    => [
                'fee'                 => (int) config('game.trading.listing_fee'),
                'days'                => (int) config('game.trading.listing_days'),
                'lookingForMaxLength' => (int) config('game.trading.looking_for_max_length'),
            ],
            'filters' => [
                'options' => SearchTradeListingsFilters::filterOptions(...),
                'active'  => fn () => $filters,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getListingsProp(SearchTradeListingsFilters $filters): array
    {
        $listings = new SearchTradeListingsQuery()
            ->handle($filters)
            ->paginate((int) config('game.trading.market_page_size'))
            ->withQueryString();

        return AppHelper::paginatorToArray($listings, fn (TradeListing $listing) => [
            'id'         => $listing->id,
            'pokemon'    => PokemonDetailsHelper::toProp($listing->pokemon),
            'sellerName' => $listing->user->name,
            'offerCount' => $listing->pending_offers_count ?? 0,
            'timeLeft'   => now()->diffForHumans($listing->expires_at, CarbonInterface::DIFF_ABSOLUTE),
        ]);
    }

    private function listableSearch(Request $request): ?string
    {
        $search = $request->string('listableSearch')->trim()->value();

        return $search === '' ? null : $search;
    }

    /**
     * @return list<RecentTradeProp>
     */
    private function getRecentTradesProp(): array
    {
        return array_values(new RecentTradesQuery()
            ->handle()
            ->limit((int) config('game.trading.recent_trades_size'))
            ->get()
            ->map($this->toRecentTradeProp(...))
            ->all());
    }

    /**
     * @return RecentTradeProp
     */
    private function toRecentTradeProp(TradeListing $listing): array
    {
        $acceptedOffer = $listing->acceptedOffer;

        return [
            'id'             => $listing->id,
            'sellerName'     => $listing->user->name,
            'buyerName'      => $acceptedOffer?->user->name,
            'listedPokemon'  => $this->toTradedPokemonProp($listing->pokemon),
            'offeredPokemon' => $acceptedOffer === null ? [] : array_values($acceptedOffer->pokemon->map($this->toTradedPokemonProp(...))->all()),
            'offeredItems'   => $acceptedOffer === null ? [] : array_values($acceptedOffer->items->map($this->describeOfferedItem(...))->all()),
            'tradedAgo'      => $listing->traded_at?->diffForHumans(['options' => CarbonInterface::JUST_NOW | CarbonInterface::ONE_DAY_WORDS]) ?? '',
        ];
    }

    private function describeOfferedItem(TradeOfferItem $offerItem): string
    {
        return $offerItem->quantity > 1
            ? "{$offerItem->quantity} " . ItemHelper::name($offerItem->item, $offerItem->quantity)
            : ItemHelper::name($offerItem->item);
    }

    /**
     * @return TradedPokemonProp
     */
    private function toTradedPokemonProp(Pokemon $pokemon): array
    {
        return [
            'name'    => $pokemon->getDisplayName(),
            'level'   => $pokemon->level,
            'boost'   => $pokemon->boost,
            'isShiny' => $pokemon->is_shiny,
        ];
    }
}
