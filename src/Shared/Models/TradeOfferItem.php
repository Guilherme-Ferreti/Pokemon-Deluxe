<?php

declare(strict_types=1);

namespace Shared\Models;

use Database\Factories\TradeOfferItemFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Override;
use Shared\Enums\InventoryItemType;

/**
 * @property string $id
 * @property string $trade_offer_id
 * @property InventoryItemType $item_type
 * @property string $item_id
 * @property int $quantity
 * @property-read TradeOffer $offer
 * @property-read EvolutionItem|Pokeball|Move|SpecialItem $item
 */
#[Unguarded]
#[WithoutTimestamps]
final class TradeOfferItem extends Model
{
    /** @use HasFactory<TradeOfferItemFactory> */
    use HasFactory, HasUuids;

    /**
     * @return BelongsTo<TradeOffer, $this>
     */
    public function offer(): BelongsTo
    {
        return $this->belongsTo(TradeOffer::class, 'trade_offer_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function item(): MorphTo
    {
        return $this->morphTo();
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'item_type' => InventoryItemType::class,
            'quantity'  => 'integer',
        ];
    }
}
