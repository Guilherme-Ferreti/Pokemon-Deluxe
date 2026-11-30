<?php

declare(strict_types=1);

namespace Shared\Models;

use Carbon\CarbonImmutable;
use Database\Factories\TrainerVictoryFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

/**
 * @property string $id
 * @property string $user_id
 * @property string $trainer_id
 * @property int $wins
 * @property CarbonImmutable $first_won_at
 * @property-read User $user
 * @property-read Trainer $trainer
 */
#[Unguarded]
#[WithoutTimestamps]
final class TrainerVictory extends Model
{
    /** @use HasFactory<TrainerVictoryFactory> */
    use HasFactory, HasUuids;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Trainer, $this>
     */
    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'wins'         => 'integer',
            'first_won_at' => 'datetime',
        ];
    }
}
