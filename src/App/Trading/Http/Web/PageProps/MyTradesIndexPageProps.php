<?php

declare(strict_types=1);

namespace App\Trading\Http\Web\PageProps;

use App\Trading\Support\TradeHistoryDescriber;
use App\Trading\Support\TradeOfferDescriber;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Shared\Enums\ListingStatus;
use Shared\Enums\OfferStatus;
use Shared\Models\Pokemon;
use Shared\Models\TradeListing;
use Shared\Models\TradeOffer;
use Shared\Models\User;

/**
 * @phpstan-import-type TextSegment from TradeOfferDescriber
 *
 * @phpstan-type TradePokemonSummaryProp array{name: string, portrait: string|null, isShiny: bool, level: int, boost: int}
 * @phpstan-type HistoryEntryProp array{id: string, listingId: string, status: ListingStatus|OfferStatus, segments: list<TextSegment>, date: string}
 */
final readonly class MyTradesIndexPageProps implements ProvidesInertiaProperties
{
    /**
     * @return array<string, mixed>
     */
    public function toInertiaProperties(RenderContext $context): array
    {
        $user = currentUser();

        return [
            'listings' => fn () => $this->getListingsProp($user),
            'offers'   => fn () => $this->getOffersProp($user),
            'history'  => fn () => $this->getHistoryProp($user),
        ];
    }

    /**
     * @return list<array{id: string, pokemon: TradePokemonSummaryProp, offerCount: int, timeLeft: string|null}>
     */
    private function getListingsProp(User $user): array
    {
        $listings = $user->tradeListings()
            ->open()
            ->with('pokemon.species')
            ->withCount(['offers as pending_offers_count' => fn (Builder $query) => $query->where('status', OfferStatus::PENDING)])
            ->latest()
            ->orderBy('id')
            ->get();

        return array_values($listings->map(fn (TradeListing $listing) => [
            'id'         => $listing->id,
            'pokemon'    => $this->toPokemonSummaryProp($listing->pokemon),
            'offerCount' => $listing->pending_offers_count ?? 0,
            'timeLeft'   => $listing->expires_at->isFuture() ? now()->diffForHumans($listing->expires_at, CarbonInterface::DIFF_ABSOLUTE) : null,
        ])->all());
    }

    /**
     * @return list<array{id: string, listingId: string, pokemon: TradePokemonSummaryProp, sellerId: string, sellerName: string, offered: string}>
     */
    private function getOffersProp(User $user): array
    {
        $offers = $user->tradeOffers()
            ->pending()
            ->with(['listing.pokemon.species', 'listing.user:id,name', 'pokemon.species', 'items.item'])
            ->latest()
            ->orderBy('id')
            ->get();

        $offerDescriber = new TradeOfferDescriber;

        return array_values($offers->map(fn (TradeOffer $offer) => [
            'id'         => $offer->id,
            'listingId'  => $offer->trade_listing_id,
            'pokemon'    => $this->toPokemonSummaryProp($offer->listing->pokemon),
            'sellerId'   => $offer->listing->user_id,
            'sellerName' => $offer->listing->user->name,
            'offered'    => $offerDescriber->describeContents($offer),
        ])->all());
    }

    /**
     * @return list<HistoryEntryProp>
     */
    private function getHistoryProp(User $user): array
    {
        $historySize = (int) config('game.trading.history_size');
        $describer   = new TradeHistoryDescriber;

        $listings = $user->tradeListings()
            ->whereNot('status', ListingStatus::OPEN)
            ->with(['pokemon.species', 'acceptedOffer.user:id,name', 'acceptedOffer.pokemon.species', 'acceptedOffer.items.item'])
            ->latest('updated_at')
            ->limit($historySize)
            ->get();

        $offers = $user->tradeOffers()
            ->whereNot('status', OfferStatus::PENDING)
            ->with(['listing.pokemon.species', 'listing.user:id,name', 'pokemon.species', 'items.item'])
            ->latest('updated_at')
            ->limit($historySize)
            ->get();

        $entries = [
            ...$listings->map(fn (TradeListing $listing) => [
                'id'         => $listing->id,
                'listingId'  => $listing->id,
                'status'     => $listing->status,
                'segments'   => $describer->describeListing($listing),
                'happenedAt' => $listing->traded_at ?? $listing->updated_at ?? $listing->created_at,
            ])->all(),
            ...$offers->map(fn (TradeOffer $offer) => [
                'id'         => $offer->id,
                'listingId'  => $offer->trade_listing_id,
                'status'     => $offer->status,
                'segments'   => $describer->describeOffer($offer),
                'happenedAt' => $offer->updated_at ?? $offer->created_at,
            ])->all(),
        ];

        usort($entries, fn (array $first, array $second) => ($second['happenedAt']?->getTimestamp() ?? 0) <=> ($first['happenedAt']?->getTimestamp() ?? 0));

        return array_map(fn (array $entry) => [
            'id'        => $entry['id'],
            'listingId' => $entry['listingId'],
            'status'    => $entry['status'],
            'segments'  => $entry['segments'],
            'date'      => $entry['happenedAt'] instanceof CarbonImmutable ? $entry['happenedAt']->format('j M Y') : '',
        ], array_slice($entries, 0, $historySize));
    }

    /**
     * @return TradePokemonSummaryProp
     */
    private function toPokemonSummaryProp(Pokemon $pokemon): array
    {
        return [
            'name'     => $pokemon->getDisplayName(),
            'portrait' => $pokemon->getDisplayPortrait(),
            'isShiny'  => $pokemon->is_shiny,
            'level'    => $pokemon->level,
            'boost'    => $pokemon->boost,
        ];
    }
}
