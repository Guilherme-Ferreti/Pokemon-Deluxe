<?php

declare(strict_types=1);

namespace App\Dashboard\Support;

use App\Dashboard\Enums\WaitingItemKind;
use App\Missions\Queries\ClaimableMissionsQuery;
use Illuminate\Support\Str;
use Shared\Enums\BattleType;
use Shared\Enums\ListingStatus;
use Shared\Models\Battle;
use Shared\Models\Species;
use Shared\Models\TowerRun;
use Shared\Models\TradeListing;
use Shared\Models\User;

/**
 * @phpstan-type WaitingItemProp array{kind: WaitingItemKind, text: string, url: string, linkLabel: string}
 */
final class WaitingItemsDescriber
{
    /**
     * @return list<WaitingItemProp>
     */
    public function describe(User $user): array
    {
        $ongoingBattle = $user->battles()->ongoing()->latest()->first();

        return [
            ...$this->describeNewPlayer($user, $ongoingBattle),
            ...$this->describeBattle($ongoingBattle),
            ...$this->describeEggs($user),
            ...$this->describeRewards($user),
            ...$this->describeOffers($user),
            ...$this->describeTowerRun($user, $ongoingBattle),
        ];
    }

    /**
     * @return list<WaitingItemProp>
     */
    private function describeNewPlayer(User $user, ?Battle $ongoingBattle): array
    {
        if ($ongoingBattle instanceof Battle || $user->battles()->exists()) {
            return [];
        }

        return [
            $this->item(WaitingItemKind::EXPLORE, 'Start exploring to find wild Pokémon.', route('exploration.web.index'), 'Explore'),
            $this->item(WaitingItemKind::DAILY_MISSIONS, 'Your first daily missions are ready.', route('missions.web.index')),
        ];
    }

    /**
     * @return list<WaitingItemProp>
     */
    private function describeBattle(?Battle $battle): array
    {
        if (! $battle instanceof Battle) {
            return [];
        }

        return [$this->item(WaitingItemKind::BATTLE, $this->battleSentence($battle), route('battle.web.show'))];
    }

    private function battleSentence(Battle $battle): string
    {
        return match ($battle->type) {
            BattleType::WILD         => "You're in the middle of a battle with a wild {$this->wildPokemonName($battle)}.",
            BattleType::BATTLE_TOWER => "You're in the middle of a Battle Tower battle.",
            default                  => "You're in the middle of a battle with " . ($battle->state->trainerName ?? 'a trainer') . '.',
        };
    }

    private function wildPokemonName(Battle $battle): string
    {
        $wildPokemon = $battle->state->opponentSide->activeCombatant();

        return Species::query()->find($wildPokemon->speciesId)?->getDisplayName($wildPokemon->isShiny) ?? 'Pokémon';
    }

    /**
     * @return list<WaitingItemProp>
     */
    private function describeEggs(User $user): array
    {
        $items = [];

        $eggsToHatch = $user->incubations()->readyToHatch()->count();

        if ($eggsToHatch > 0) {
            $items[] = $this->item(
                WaitingItemKind::EGGS,
                $eggsToHatch === 1 ? '1 egg is ready to hatch.' : "{$eggsToHatch} eggs are ready to hatch.",
                route('pokemon.web.nursery'),
            );
        }

        $pokemonToCatch = $user->incubations()->readyToCatch()->count();

        if ($pokemonToCatch > 0) {
            $items[] = $this->item(
                WaitingItemKind::EGGS,
                $pokemonToCatch === 1 ? '1 hatched Pokémon is ready to catch.' : "{$pokemonToCatch} hatched Pokémon are ready to catch.",
                route('pokemon.web.nursery'),
            );
        }

        return $items;
    }

    /**
     * @return list<WaitingItemProp>
     */
    private function describeRewards(User $user): array
    {
        $rewardCount = new ClaimableMissionsQuery()->handle($user)->count();

        if ($rewardCount === 0) {
            return [];
        }

        return [$this->item(WaitingItemKind::REWARDS, $rewardCount . ' ' . Str::plural('reward', $rewardCount) . ' to claim.', route('missions.web.index'))];
    }

    /**
     * @return list<WaitingItemProp>
     */
    private function describeOffers(User $user): array
    {
        $listings = $user->tradeListings()
            ->where('status', ListingStatus::OPEN)
            ->whereHas('offers', fn ($query) => $query->pending())
            ->with(['pokemon.species', 'offers' => fn ($query) => $query->pending()->with('user:id,name')->latest()])
            ->oldest()
            ->get();

        return array_values($listings->map(fn (TradeListing $listing) => $this->item(
            WaitingItemKind::OFFERS,
            $this->offerSentence($listing),
            route('trading.web.listings.show', $listing),
        ))->all());
    }

    private function offerSentence(TradeListing $listing): string
    {
        $pokemonName = $listing->pokemon->getDisplayName();
        $offerCount  = $listing->offers->count();
        $offerer     = $listing->offers->first()?->user->name;

        if ($offerCount === 1 && $offerer !== null) {
            return "{$offerer} made an offer on your {$pokemonName}.";
        }

        return "{$offerCount} offers on your {$pokemonName}.";
    }

    /**
     * @return list<WaitingItemProp>
     */
    private function describeTowerRun(User $user, ?Battle $ongoingBattle): array
    {
        $run = $user->towerRuns()->active()->first();

        if (! $run instanceof TowerRun || $ongoingBattle?->type === BattleType::BATTLE_TOWER) {
            return [];
        }

        return [$this->item(WaitingItemKind::TOWER_RUN, "Your Battle Tower run is waiting at floor {$run->floor}.", route('battle-tower.web.index'))];
    }

    /**
     * @return WaitingItemProp
     */
    private function item(WaitingItemKind $kind, string $text, string $url, string $linkLabel = 'Go'): array
    {
        return ['kind' => $kind, 'text' => $text, 'url' => $url, 'linkLabel' => $linkLabel];
    }
}
