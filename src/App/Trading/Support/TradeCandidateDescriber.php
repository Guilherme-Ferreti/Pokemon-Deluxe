<?php

declare(strict_types=1);

namespace App\Trading\Support;

use App\BattleTower\Queries\ActiveTowerRunQuery;
use App\Trading\Enums\UntradeableReason;
use App\Trading\Mechanics\TradeabilityChecker;
use App\Trading\Queries\TradeCandidatesQuery;
use Shared\Enums\InventoryItemType;
use Shared\Enums\PokemonGender;
use Shared\Enums\PokemonType;
use Shared\Enums\SpecialItemCategory;
use Shared\Helpers\ItemHelper;
use Shared\Models\Battle;
use Shared\Models\InventoryItem;
use Shared\Models\Move;
use Shared\Models\Pokemon;
use Shared\Models\SpecialItem;
use Shared\Models\TowerRun;
use Shared\Models\User;

/**
 * @phpstan-type TradeCandidatePokemonProp array{id: string, name: string, gender: PokemonGender, portrait: string|null, isShiny: bool, level: int, boost: int, types: list<PokemonType>, untradeableReason: string|null}
 * @phpstan-type TradeCandidateItemProp array{inventoryItemId: string, name: string, sprite: string|null, quantity: int}
 */
final class TradeCandidateDescriber
{
    /**
     * @return list<TradeCandidatePokemonProp>
     */
    public function describePokemon(User $user, ?string $search): array
    {
        $ongoingBattle    = $user->battles()->ongoing()->first();
        $activeTowerRun   = new ActiveTowerRunQuery()->handle($user)->first();
        $isPartyAtMinimum = $user->pokemon()->inParty()->count() <= 1;

        return array_values(new TradeCandidatesQuery()
            ->handle($user, $search)
            ->limit((int) config('game.trading.candidate_picker_size'))
            ->get()
            ->map(fn (Pokemon $pokemon) => [
                'id'                => $pokemon->id,
                'name'              => $pokemon->getDisplayName(),
                'gender'            => $pokemon->gender,
                'portrait'          => $pokemon->getDisplayPortrait(),
                'isShiny'           => $pokemon->is_shiny,
                'level'             => $pokemon->level,
                'boost'             => $pokemon->boost,
                'types'             => array_values($pokemon->species->types->all()),
                'untradeableReason' => $this->untradeableReason($pokemon, $ongoingBattle, $activeTowerRun, $isPartyAtMinimum),
            ])
            ->all());
    }

    /**
     * @return list<TradeCandidateItemProp>
     */
    public function describeItems(User $user): array
    {
        return array_values($user->inventoryItems()
            ->owned()
            ->with('item')
            ->get()
            ->reject(fn (InventoryItem $inventoryItem) => $inventoryItem->item instanceof SpecialItem && $inventoryItem->item->category === SpecialItemCategory::KEY_ITEM)
            ->sortBy(fn (InventoryItem $inventoryItem) => [$inventoryItem->item_type !== InventoryItemType::TM, ItemHelper::name($inventoryItem->item)])
            ->map(fn (InventoryItem $inventoryItem) => [
                'inventoryItemId' => $inventoryItem->id,
                'name'            => ItemHelper::name($inventoryItem->item),
                'sprite'          => $inventoryItem->item instanceof Move ? $inventoryItem->item->tmSprite() : $inventoryItem->item->sprite,
                'quantity'        => $inventoryItem->quantity,
            ])
            ->all());
    }

    private function untradeableReason(Pokemon $pokemon, ?Battle $ongoingBattle, ?TowerRun $activeTowerRun, bool $isPartyAtMinimum): ?string
    {
        $untradeableReason = new TradeabilityChecker()->check($pokemon, $ongoingBattle, $activeTowerRun);

        if ($untradeableReason instanceof UntradeableReason) {
            return $untradeableReason->label();
        }

        return $pokemon->in_party && $isPartyAtMinimum ? 'Last in party' : null;
    }
}
