<?php

declare(strict_types=1);

namespace Shared\Models;

use Carbon\CarbonImmutable;
use Database\Factories\TradeListingFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;
use Shared\Enums\ListingStatus;

/**
 * @property string $id
 * @property string $user_id
 * @property string $pokemon_id
 * @property string|null $looking_for
 * @property ListingStatus $status
 * @property int $fee
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $traded_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 * @property-read Pokemon $pokemon
 * @property-read EloquentCollection<int, TradeOffer> $offers
 */
#[Unguarded]
final class TradeListing extends Model
{
    /** @use HasFactory<TradeListingFactory> */
    use HasFactory, HasUuids;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Pokemon, $this>
     */
    public function pokemon(): BelongsTo
    {
        return $this->belongsTo(Pokemon::class);
    }

    /**
     * @return HasMany<TradeOffer, $this>
     */
    public function offers(): HasMany
    {
        return $this->hasMany(TradeOffer::class);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'status'     => ListingStatus::class,
            'fee'        => 'integer',
            'expires_at' => 'datetime',
            'traded_at'  => 'datetime',
        ];
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where('status', ListingStatus::OPEN);
    }
}
