<?php

declare(strict_types=1);

namespace App\Trading\Http\Web\PageProps;

use App\Trading\Filters\SearchTradeListingsFilters;
use App\Trading\Queries\RecentTradesQuery;
use App\Trading\Queries\SearchTradeListingsQuery;
use App\Trading\Support\RecentTradeDescriber;
use App\Trading\Support\TradeCandidateDescriber;
use App\Trading\Support\TradeListingCardDescriber;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Shared\Helpers\AppHelper;

/**
 * @phpstan-import-type RecentTradeProp from RecentTradeDescriber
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

        return AppHelper::paginatorToArray($listings, new TradeListingCardDescriber()->describe(...));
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
            ->map(new RecentTradeDescriber()->describe(...))
            ->all());
    }
}
