<?php

declare(strict_types=1);

namespace Shared\Models;

use Database\Factories\TrainerFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;
use Shared\Enums\PokemonType;
use Shared\Enums\Region;
use Shared\Enums\TrainerCategory;
use Shared\Enums\TrainerRole;

/**
 * @property string $id
 * @property string $slug
 * @property string $name
 * @property string $trainer_class
 * @property string|null $sprite
 * @property TrainerRole $role
 * @property TrainerCategory|null $category
 * @property Region|null $region
 * @property string|null $badge_name
 * @property PokemonType|null $gym_type
 * @property int $position
 * @property int $payout
 * @property-read EloquentCollection<int, TrainerPokemon> $team
 */
#[Unguarded]
#[WithoutTimestamps]
final class Trainer extends Model
{
    /** @use HasFactory<TrainerFactory> */
    use HasFactory, HasUuids;

    /**
     * @return HasMany<TrainerPokemon, $this>
     */
    public function team(): HasMany
    {
        return $this->hasMany(TrainerPokemon::class)->orderBy('position');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'role'     => TrainerRole::class,
            'category' => TrainerCategory::class,
            'region'   => Region::class,
            'gym_type' => PokemonType::class,
            'position' => 'integer',
            'payout'   => 'integer',
        ];
    }
}
