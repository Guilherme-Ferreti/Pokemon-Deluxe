<?php

declare(strict_types=1);

namespace App\Trading\Http\Web\PageProps;

use App\BattleTower\Queries\ActiveTowerRunQuery;
use App\Trading\Enums\UntradeableReason;
use App\Trading\Filters\SearchTradeListingsFilters;
use App\Trading\Mechanics\TradeabilityChecker;
use App\Trading\Queries\ListablePokemonQuery;
use App\Trading\Queries\RecentTradesQuery;
use App\Trading\Queries\SearchTradeListingsQuery;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Shared\Enums\PokemonGender;
use Shared\Enums\PokemonType;
use Shared\Helpers\AppHelper;
use Shared\Helpers\ItemHelper;
use Shared\Helpers\PokemonDetailsHelper;
use Shared\Models\Battle;
use Shared\Models\Pokemon;
use Shared\Models\TowerRun;
use Shared\Models\TradeListing;
use Shared\Models\TradeOfferItem;

/**
 * @phpstan-type TradedPokemonProp array{name: string, level: int, boost: int, isShiny: bool}
 * @phpstan-type ListablePokemonProp array{id: string, name: string, gender: PokemonGender, portrait: string|null, isShiny: bool, level: int, boost: int, types: list<PokemonType>, unlistableReason: string|null}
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
            'listablePokemon' => Inertia::optional(fn () => $this->getListablePokemonProp($context->request)),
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

    /**
     * @return list<ListablePokemonProp>
     */
    private function getListablePokemonProp(Request $request): array
    {
        $user   = currentUser();
        $search = $request->string('listableSearch')->trim()->value();

        $ongoingBattle    = $user->battles()->ongoing()->first();
        $activeTowerRun   = new ActiveTowerRunQuery()->handle($user)->first();
        $isPartyAtMinimum = $user->pokemon()->inParty()->count() <= 1;

        return array_values(new ListablePokemonQuery()
            ->handle($user, $search === '' ? null : $search)
            ->limit((int) config('game.trading.listing_picker_size'))
            ->get()
            ->map(fn (Pokemon $pokemon) => [
                'id'               => $pokemon->id,
                'name'             => $pokemon->getDisplayName(),
                'gender'           => $pokemon->gender,
                'portrait'         => $pokemon->getDisplayPortrait(),
                'isShiny'          => $pokemon->is_shiny,
                'level'            => $pokemon->level,
                'boost'            => $pokemon->boost,
                'types'            => array_values($pokemon->species->types->all()),
                'unlistableReason' => $this->unlistableReason($pokemon, $ongoingBattle, $activeTowerRun, $isPartyAtMinimum),
            ])
            ->all());
    }

    private function unlistableReason(Pokemon $pokemon, ?Battle $ongoingBattle, ?TowerRun $activeTowerRun, bool $isPartyAtMinimum): ?string
    {
        $untradeableReason = new TradeabilityChecker()->check($pokemon, $ongoingBattle, $activeTowerRun);

        if ($untradeableReason instanceof UntradeableReason) {
            return $untradeableReason->label();
        }

        return $pokemon->in_party && $isPartyAtMinimum ? 'Last in party' : null;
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
