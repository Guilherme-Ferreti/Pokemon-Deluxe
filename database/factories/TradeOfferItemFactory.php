<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Shared\Enums\InventoryItemType;
use Shared\Models\EvolutionItem;
use Shared\Models\Move;
use Shared\Models\Pokeball;
use Shared\Models\SpecialItem;
use Shared\Models\TradeOffer;
use Shared\Models\TradeOfferItem;

/**
 * @extends Factory<TradeOfferItem>
 */
final class TradeOfferItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'trade_offer_id' => TradeOffer::factory(),
            'item_type'      => InventoryItemType::POKEBALL,
            'item_id'        => Pokeball::factory(),
            'quantity'       => fake()->numberBetween(1, 10),
        ];
    }

    public function forItem(EvolutionItem|Pokeball|Move|SpecialItem $item): static
    {
        return $this->state([
            'item_type' => InventoryItemType::fromModel($item),
            'item_id'   => $item->getKey(),
        ]);
    }
}
