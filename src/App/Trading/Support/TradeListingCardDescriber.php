<?php

declare(strict_types=1);

namespace App\Trading\Support;

use Carbon\CarbonInterface;
use Shared\Helpers\PokemonDetailsHelper;
use Shared\Models\TradeListing;

/**
 * @phpstan-import-type PokemonDetailsProp from PokemonDetailsHelper
 *
 * @phpstan-type TradeListingCardProp array{id: string, pokemon: PokemonDetailsProp, sellerId: string, sellerName: string, offerCount: int, timeLeft: string}
 */
final class TradeListingCardDescriber
{
    /**
     * @return TradeListingCardProp
     */
    public function describe(TradeListing $listing): array
    {
        return [
            'id'         => $listing->id,
            'pokemon'    => PokemonDetailsHelper::toProp($listing->pokemon),
            'sellerId'   => $listing->user_id,
            'sellerName' => $listing->user->name,
            'offerCount' => $listing->pending_offers_count ?? 0,
            'timeLeft'   => now()->diffForHumans($listing->expires_at, CarbonInterface::DIFF_ABSOLUTE),
        ];
    }
}
