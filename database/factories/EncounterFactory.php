<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Override;
use Shared\Enums\Area;
use Shared\Enums\EncounterKind;
use Shared\Enums\PokemonGender;
use Shared\Enums\PokemonGenderRate;
use Shared\Models\Encounter;
use Shared\Models\Species;
use Shared\Models\User;
use Shared\ValueObjects\EncounterTrainerPokemon;
use Shared\ValueObjects\EncounterTrainerTeam;

/**
 * @extends Factory<Encounter>
 */
final class EncounterFactory extends Factory
{
    #[Override]
    protected $model = Encounter::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id'    => User::factory(),
            'area'       => fake()->randomElement(Area::cases()),
            'kind'       => EncounterKind::POKEMON,
            'species_id' => Species::factory(),
            'level'      => fake()->numberBetween(2, 12),
            'is_shiny'   => fake()->boolean(1),
            'gender'     => fn (array $attributes) => Species::findOrFail((string) $attributes['species_id'])->getRandomGender(),
        ];
    }

    public function trainer(?EncounterTrainerTeam $team = null): static
    {
        return $this->state(fn () => [
            'kind'          => EncounterKind::TRAINER,
            'species_id'    => null,
            'level'         => null,
            'is_shiny'      => false,
            'gender'        => null,
            'trainer_name'  => 'Sam',
            'trainer_class' => 'Bug Catcher',
            'trainer_team'  => $team ?? new EncounterTrainerTeam([
                new EncounterTrainerPokemon(
                    speciesId: Species::factory()->create(['gender_rate' => PokemonGenderRate::GENDERLESS])->id,
                    level: 5,
                    isShiny: false,
                    gender: PokemonGender::GENDERLESS,
                ),
            ]),
            'payout' => 500,
        ]);
    }
}
