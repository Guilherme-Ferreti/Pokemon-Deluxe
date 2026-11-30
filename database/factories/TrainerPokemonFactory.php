<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Shared\Enums\PokemonGender;
use Shared\Models\Species;
use Shared\Models\Trainer;
use Shared\Models\TrainerPokemon;

/**
 * @extends Factory<TrainerPokemon>
 */
final class TrainerPokemonFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'trainer_id' => Trainer::factory(),
            'species_id' => Species::factory(),
            'level'      => fake()->numberBetween(5, 100),
            'boost'      => 0,
            'is_shiny'   => false,
            'gender'     => PokemonGender::MALE,
            'move_slugs' => ['tackle'],
            'position'   => 1,
        ];
    }
}
