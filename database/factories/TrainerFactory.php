<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Shared\Enums\PokemonType;
use Shared\Enums\Region;
use Shared\Enums\TrainerCategory;
use Shared\Enums\TrainerRole;
use Shared\Models\Trainer;

/**
 * @extends Factory<Trainer>
 */
final class TrainerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug'          => fake()->unique()->slug(3),
            'name'          => fake()->firstName(),
            'trainer_class' => 'Hiker',
            'sprite'        => null,
            'role'          => TrainerRole::TRAINER,
            'category'      => TrainerCategory::OUTDOORS,
            'region'        => null,
            'badge_name'    => null,
            'gym_type'      => null,
            'position'      => 0,
            'payout'        => fake()->numberBetween(1, 20) * 500,
        ];
    }

    public function gymLeader(Region $region = Region::KANTO, int $position = 1, PokemonType $gymType = PokemonType::ROCK): static
    {
        return $this->state([
            'trainer_class' => 'Gym Leader',
            'role'          => TrainerRole::GYM_LEADER,
            'category'      => null,
            'region'        => $region,
            'badge_name'    => fake()->word() . ' Badge',
            'gym_type'      => $gymType,
            'position'      => $position,
        ]);
    }
}
