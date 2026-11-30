<?php

declare(strict_types=1);

namespace App\Trading\Support;

use App\BattleTower\Queries\ActiveTowerRunQuery;
use App\Trading\Enums\UntradeableReason;
use App\Trading\Mechanics\TradeabilityChecker;
use Shared\Enums\ListingStatus;
use Shared\Models\Pokemon;
use Shared\Models\User;

/**
 * @phpstan-type ListingRulesProp array{fee: int, days: int, lookingForMaxLength: int}
 * @phpstan-type ListingAvailabilityProp array{openListingId: string|null, unlistableReason: string|null, rules: ListingRulesProp}
 */
final class ListingAvailabilityDescriber
{
    /**
     * @return ListingAvailabilityProp
     */
    public function describe(User $user, Pokemon $pokemon): array
    {
        $openListingId = $user->tradeListings()
            ->where('pokemon_id', $pokemon->id)
            ->where('status', ListingStatus::OPEN)
            ->value('id');

        return [
            'openListingId'    => $openListingId,
            'unlistableReason' => $openListingId === null ? $this->unlistableReason($user, $pokemon) : null,
            'rules'            => $this->describeRules(),
        ];
    }

    /**
     * @return ListingRulesProp
     */
    public function describeRules(): array
    {
        return [
            'fee'                 => (int) config('game.trading.listing_fee'),
            'days'                => (int) config('game.trading.listing_days'),
            'lookingForMaxLength' => (int) config('game.trading.looking_for_max_length'),
        ];
    }

    private function unlistableReason(User $user, Pokemon $pokemon): ?string
    {
        $untradeableReason = new TradeabilityChecker()->check(
            $pokemon,
            $user->battles()->ongoing()->first(),
            new ActiveTowerRunQuery()->handle($user)->first(),
        );

        if ($untradeableReason instanceof UntradeableReason) {
            return $untradeableReason->reason();
        }

        if ($pokemon->in_party && $user->pokemon()->inParty()->count() <= 1) {
            return 'It is your last party Pokémon';
        }

        return null;
    }
}
