<?php

declare(strict_types=1);

namespace Shared\Models;

use Carbon\CarbonImmutable;
use Database\Factories\CaptureFeedEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;
use Shared\Enums\CatchSource;

/**
 * @property string $id
 * @property string $user_id
 * @property string|null $pokemon_id
 * @property string $species_id
 * @property int $level
 * @property bool $is_shiny
 * @property CatchSource $source
 * @property CarbonImmutable|null $created_at
 * @property-read User $user
 * @property-read Pokemon|null $pokemon
 * @property-read Species $species
 */
#[Unguarded]
final class CaptureFeedEntry extends Model
{
    /** @use HasFactory<CaptureFeedEntryFactory> */
    use HasFactory, HasUuids;

    public const null UPDATED_AT = null;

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
     * @return BelongsTo<Species, $this>
     */
    public function species(): BelongsTo
    {
        return $this->belongsTo(Species::class);
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'level'    => 'integer',
            'is_shiny' => 'boolean',
            'source'   => CatchSource::class,
        ];
    }
}
