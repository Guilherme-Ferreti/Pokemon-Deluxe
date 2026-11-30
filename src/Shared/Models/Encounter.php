<?php

declare(strict_types=1);

namespace Shared\Models;

use App\Pokemon\ValueObjects\NewPokemon;
use Carbon\CarbonImmutable;
use Database\Factories\EncounterFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;
use Override;
use Shared\Casts\AsEncounterTrainerTeam;
use Shared\Enums\Area;
use Shared\Enums\EncounterKind;
use Shared\Enums\PokemonGender;
use Shared\ValueObjects\EncounterTrainerTeam;

/**
 * @property string $id
 * @property string $user_id
 * @property Area $area
 * @property EncounterKind $kind
 * @property string|null $species_id
 * @property int|null $level
 * @property bool $is_shiny
 * @property PokemonGender|null $gender
 * @property string|null $trainer_name
 * @property string|null $trainer_class
 * @property EncounterTrainerTeam|null $trainer_team
 * @property int|null $payout
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 * @property-read Species|null $species
 */
#[Unguarded]
final class Encounter extends Model
{
    /** @use HasFactory<EncounterFactory> */
    use HasFactory, HasUuids;

    #[Override]
    protected function casts(): array
    {
        return [
            'area'         => Area::class,
            'kind'         => EncounterKind::class,
            'level'        => 'integer',
            'is_shiny'     => 'boolean',
            'gender'       => PokemonGender::class,
            'trainer_team' => AsEncounterTrainerTeam::class,
            'payout'       => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Species, $this>
     */
    public function species(): BelongsTo
    {
        return $this->belongsTo(Species::class);
    }

    public function isTrainer(): bool
    {
        return $this->kind === EncounterKind::TRAINER;
    }

    public function trainerFullName(): string
    {
        throw_if(! $this->isTrainer(), LogicException::class, 'Only a trainer encounter has a trainer name.');

        return "{$this->trainer_class} {$this->trainer_name}";
    }

    public function toNewPokemon(): NewPokemon
    {
        throw_if($this->isTrainer() || ! $this->species instanceof Species || $this->level === null || $this->gender === null, LogicException::class, 'Only a wild Pokémon encounter can become a Pokémon.');

        return new NewPokemon(
            species: $this->species,
            level: $this->level,
            isShiny: $this->is_shiny,
            gender: $this->gender,
        );
    }
}
