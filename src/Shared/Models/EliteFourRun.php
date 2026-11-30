<?php

declare(strict_types=1);

namespace Shared\Models;

use Carbon\CarbonImmutable;
use Database\Factories\EliteFourRunFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;
use Shared\Enums\EliteFourRunStatus;
use Shared\Enums\Region;

/**
 * @property string $id
 * @property string $user_id
 * @property string|null $battle_id
 * @property Region $region
 * @property int $stage
 * @property EliteFourRunStatus $status
 * @property int $champion_prize
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 * @property-read Battle|null $battle
 */
#[Unguarded]
final class EliteFourRun extends Model
{
    /** @use HasFactory<EliteFourRunFactory> */
    use HasFactory, HasUuids;

    public const int CHAMPION_STAGE = 5;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Battle, $this>
     */
    public function battle(): BelongsTo
    {
        return $this->belongsTo(Battle::class);
    }

    public function isAtChampion(): bool
    {
        return $this->stage === self::CHAMPION_STAGE;
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'region'         => Region::class,
            'stage'          => 'integer',
            'status'         => EliteFourRunStatus::class,
            'champion_prize' => 'integer',
        ];
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', EliteFourRunStatus::ACTIVE);
    }
}
