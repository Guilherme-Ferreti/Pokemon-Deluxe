<?php

declare(strict_types=1);

namespace App\Trading\Support;

use Shared\Helpers\ItemHelper;
use Shared\Models\Pokemon;
use Shared\Models\TradeOffer;
use Shared\Models\TradeOfferItem;

/**
 * @phpstan-type TextSegment array{text: string, isStrong: bool}
 */
final class TradeOfferDescriber
{
    public function describeItem(TradeOfferItem $offerItem): string
    {
        return $offerItem->quantity > 1
            ? "{$offerItem->quantity} " . ItemHelper::name($offerItem->item, $offerItem->quantity)
            : ItemHelper::name($offerItem->item);
    }

    public function describeContents(TradeOffer $offer): string
    {
        return implode('', array_column($this->contentsSegments($offer), 'text'));
    }

    /**
     * @return list<TextSegment>
     */
    public function contentsSegments(TradeOffer $offer): array
    {
        $parts = [
            ...$offer->pokemon->map(fn (Pokemon $pokemon) => ['text' => $pokemon->getDisplayName(), 'isStrong' => true])->all(),
            ...$offer->items->map(fn (TradeOfferItem $offerItem) => ['text' => $this->describeItem($offerItem), 'isStrong' => false])->all(),
        ];

        $segments = [];

        foreach ($parts as $index => $part) {
            if ($index > 0) {
                $segments[] = ['text' => ' + ', 'isStrong' => false];
            }

            $segments[] = $part;
        }

        return $segments;
    }
}
