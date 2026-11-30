<?php

declare(strict_types=1);

namespace App\Missions\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use LogicException;
use Shared\Enums\InventoryItemType;
use Shared\Helpers\ItemHelper;
use Shared\Models\EvolutionItem;
use Shared\Models\Move;
use Shared\Models\Pokeball;
use Shared\Models\SpecialItem;
use Shared\ValueObjects\MissionReward;
use Shared\ValueObjects\MissionRewardItem;

final class MissionRewardDescriber
{
    /**
     * @return list<array{name: string, sprite: string|null}>
     */
    public function items(MissionReward $reward): array
    {
        return array_map($this->describeItem(...), $reward->items);
    }

    public function sentence(MissionReward $reward): string
    {
        $parts = array_map(fn (array $item): string => $item['name'], $this->items($reward));

        if ($reward->money > 0) {
            array_unshift($parts, '₽ ' . number_format($reward->money));
        }

        return Arr::join($parts, ', ', ' and ');
    }

    /**
     * @return array{name: string, sprite: string|null}
     */
    private function describeItem(MissionRewardItem $rewardItem): array
    {
        if ($rewardItem->randomPool !== null) {
            $poolName = lcfirst($rewardItem->randomPool->label());

            return [
                'name'   => $rewardItem->quantity === 1 ? "a {$poolName}" : number_format($rewardItem->quantity) . ' ' . Str::plural($poolName),
                'sprite' => null,
            ];
        }

        $item = $this->findItem($rewardItem);

        return [
            'name'   => number_format($rewardItem->quantity) . ' ' . ItemHelper::name($item, $rewardItem->quantity),
            'sprite' => $item instanceof Move ? $item->tmSprite() : $item->sprite,
        ];
    }

    private function findItem(MissionRewardItem $rewardItem): EvolutionItem|Pokeball|Move|SpecialItem
    {
        $query = match ($rewardItem->itemType) {
            InventoryItemType::POKEBALL       => Pokeball::query(),
            InventoryItemType::EVOLUTION_ITEM => EvolutionItem::query(),
            InventoryItemType::TM             => Move::query(),
            InventoryItemType::SPECIAL_ITEM   => SpecialItem::query(),
            null                              => throw new LogicException('A random reward item has no item to describe.'),
        };

        return $query->where('slug', $rewardItem->slug)->firstOrFail();
    }
}
