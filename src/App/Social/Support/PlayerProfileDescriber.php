<?php

declare(strict_types=1);

namespace App\Social\Support;

use App\Trading\Filters\SearchTradeListingsFilters;
use App\Trading\Queries\SearchTradeListingsQuery;
use App\Trading\Support\TradeListingCardDescriber;
use Carbon\CarbonImmutable;
use Shared\Enums\Region;
use Shared\Enums\TrainerRole;
use Shared\Models\Species;
use Shared\Models\Trainer;
use Shared\Models\TrainerVictory;
use Shared\Models\User;

/**
 * @phpstan-import-type TradeListingCardProp from TradeListingCardDescriber
 *
 * @phpstan-type RegionBadgesProp array{region: Region, label: string, badges: list<array{name: string, isEarned: bool}>, hasBeatenEliteFour: bool, isChampion: bool}
 * @phpstan-type PlayerProfileProp array{id: string, name: string, joinedAt: CarbonImmutable|null, pokedexCount: int, speciesCount: int, shinyCount: int, bestTowerFloor: int, regions: list<RegionBadgesProp>, listings: list<TradeListingCardProp>}
 */
final class PlayerProfileDescriber
{
    /**
     * @return PlayerProfileProp
     */
    public function describe(User $user): array
    {
        return [
            'id'             => $user->id,
            'name'           => $user->name,
            'joinedAt'       => $user->created_at,
            'pokedexCount'   => $user->pokemon()->distinct()->count('species_id'),
            'speciesCount'   => Species::query()->count(),
            'shinyCount'     => $user->pokemon()->where('is_shiny', true)->count(),
            'bestTowerFloor' => $user->best_tower_floor,
            'regions'        => $this->describeRegions($user),
            'listings'       => $this->describeListings($user),
        ];
    }

    /**
     * @return list<RegionBadgesProp>
     */
    private function describeRegions(User $user): array
    {
        $beatenTrainerIds = TrainerVictory::query()->whereBelongsTo($user)->pluck('trainer_id')->all();

        $regionTrainers = Trainer::query()
            ->whereIn('role', [TrainerRole::GYM_LEADER, TrainerRole::ELITE_FOUR, TrainerRole::CHAMPION])
            ->whereNotNull('region')
            ->orderBy('position')
            ->get();

        return array_map(function (Region $region) use ($regionTrainers, $beatenTrainerIds): array {
            $trainers = $regionTrainers->where('region', $region);

            $isBeaten  = fn (Trainer $trainer) => in_array($trainer->id, $beatenTrainerIds, true);
            $eliteFour = $trainers->where('role', TrainerRole::ELITE_FOUR);
            $champions = $trainers->where('role', TrainerRole::CHAMPION);

            return [
                'region' => $region,
                'label'  => $region->label(),
                'badges' => array_values($trainers
                    ->where('role', TrainerRole::GYM_LEADER)
                    ->map(fn (Trainer $leader) => ['name' => $leader->badge_name ?? $leader->name, 'isEarned' => $isBeaten($leader)])
                    ->all()),
                'hasBeatenEliteFour' => $eliteFour->isNotEmpty() && $eliteFour->every($isBeaten),
                'isChampion'         => $champions->isNotEmpty() && $champions->every($isBeaten),
            ];
        }, Region::cases());
    }

    /**
     * @return list<TradeListingCardProp>
     */
    private function describeListings(User $user): array
    {
        $filters = new SearchTradeListingsFilters(search: null, types: [], isShiny: false, minBoost: null, minLevel: null);

        return array_values(new SearchTradeListingsQuery()
            ->handle($filters)
            ->where('trade_listings.user_id', $user->id)
            ->get()
            ->map(new TradeListingCardDescriber()->describe(...))
            ->all());
    }
}
