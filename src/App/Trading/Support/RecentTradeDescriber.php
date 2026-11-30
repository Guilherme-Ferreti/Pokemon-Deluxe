<?php

declare(strict_types=1);

namespace App\Trading\Support;

use Carbon\CarbonInterface;
use Shared\Models\Pokemon;
use Shared\Models\TradeListing;

/**
 * @phpstan-type TradedPokemonProp array{name: string, level: int, boost: int, isShiny: bool}
 * @phpstan-type RecentTradeProp array{id: string, sellerId: string, sellerName: string, buyerId: string|null, buyerName: string|null, listedPokemon: TradedPokemonProp, offeredPokemon: list<TradedPokemonProp>, offeredItems: list<string>, tradedAgo: string}
 */
final class RecentTradeDescriber
{
    /**
     * @return RecentTradeProp
     */
    public function describe(TradeListing $listing): array
    {
        $acceptedOffer = $listing->acceptedOffer;

        return [
            'id'             => $listing->id,
            'sellerId'       => $listing->user_id,
            'sellerName'     => $listing->user->name,
            'buyerId'        => $acceptedOffer?->user_id,
            'buyerName'      => $acceptedOffer?->user->name,
            'listedPokemon'  => $this->describePokemon($listing->pokemon),
            'offeredPokemon' => $acceptedOffer === null ? [] : array_values($acceptedOffer->pokemon->map($this->describePokemon(...))->all()),
            'offeredItems'   => $acceptedOffer === null ? [] : array_values($acceptedOffer->items->map(new TradeOfferDescriber()->describeItem(...))->all()),
            'tradedAgo'      => $listing->traded_at?->diffForHumans(['options' => CarbonInterface::JUST_NOW | CarbonInterface::ONE_DAY_WORDS]) ?? '',
        ];
    }

    /**
     * @return TradedPokemonProp
     */
    private function describePokemon(Pokemon $pokemon): array
    {
        return [
            'name'    => $pokemon->getDisplayName(),
            'level'   => $pokemon->level,
            'boost'   => $pokemon->boost,
            'isShiny' => $pokemon->is_shiny,
        ];
    }
}
