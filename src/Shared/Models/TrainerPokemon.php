<?php

declare(strict_types=1);

namespace Shared\Models;

use Database\Factories\TrainerPokemonFactory;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;
use Shared\Enums\PokemonGender;

/**
 * @property string $id
 * @property string $trainer_id
 * @property string $species_id
 * @property int $level
 * @property int $boost
 * @property bool $is_shiny
 * @property PokemonGender $gender
 * @property list<string> $move_slugs
 * @property int $position
 * @property-read Trainer $trainer
 * @property-read Species $species
 */
#[Table('trainer_pokemon')]
#[Unguarded]
#[WithoutTimestamps]
final class TrainerPokemon extends Model
{
    /** @use HasFactory<TrainerPokemonFactory> */
    use HasFactory, HasUuids;

    /**
     * @return BelongsTo<Trainer, $this>
     */
    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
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
            'level'      => 'integer',
            'boost'      => 'integer',
            'is_shiny'   => 'boolean',
            'gender'     => PokemonGender::class,
            'move_slugs' => 'array',
            'position'   => 'integer',
        ];
    }
}
