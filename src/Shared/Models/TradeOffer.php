<?php

declare(strict_types=1);

namespace Shared\Models;

use Carbon\CarbonImmutable;
use Database\Factories\TradeOfferFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;
use Shared\Enums\OfferStatus;

/**
 * @property string $id
 * @property string $trade_listing_id
 * @property string $user_id
 * @property OfferStatus $status
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read TradeListing $listing
 * @property-read User $user
 * @property-read EloquentCollection<int, Pokemon> $pokemon
 * @property-read EloquentCollection<int, TradeOfferItem> $items
 */
#[Unguarded]
final class TradeOffer extends Model
{
    /** @use HasFactory<TradeOfferFactory> */
    use HasFactory, HasUuids;

    /**
     * @return BelongsTo<TradeListing, $this>
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(TradeListing::class, 'trade_listing_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsToMany<Pokemon, $this>
     */
    public function pokemon(): BelongsToMany
    {
        return $this->belongsToMany(Pokemon::class, 'trade_offer_pokemon');
    }

    /**
     * @return HasMany<TradeOfferItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(TradeOfferItem::class);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'status' => OfferStatus::class,
        ];
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', OfferStatus::PENDING);
    }
}
