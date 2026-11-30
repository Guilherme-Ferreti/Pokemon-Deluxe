<?php

declare(strict_types=1);

namespace Shared\Models;

use Carbon\CarbonImmutable;
use Database\Factories\TowerRunFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;
use Shared\Casts\AsTowerTeam;
use Shared\Enums\TowerRunStatus;
use Shared\ValueObjects\TowerTeam;

/**
 * @property string $id
 * @property string $user_id
 * @property string|null $battle_id
 * @property TowerRunStatus $status
 * @property int $floor
 * @property TowerTeam $team
 * @property int $battle_points_earned
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 * @property-read Battle|null $battle
 */
#[Unguarded]
final class TowerRun extends Model
{
    /** @use HasFactory<TowerRunFactory> */
    use HasFactory, HasUuids;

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

    #[Override]
    protected function casts(): array
    {
        return [
            'status'               => TowerRunStatus::class,
            'floor'                => 'integer',
            'team'                 => AsTowerTeam::class,
            'battle_points_earned' => 'integer',
        ];
    }

    /**
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', TowerRunStatus::ACTIVE);
    }
}
