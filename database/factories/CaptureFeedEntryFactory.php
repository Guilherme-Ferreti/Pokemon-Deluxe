<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Shared\Enums\CatchSource;
use Shared\Models\CaptureFeedEntry;
use Shared\Models\Species;
use Shared\Models\User;

/**
 * @extends Factory<CaptureFeedEntry>
 */
final class CaptureFeedEntryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id'    => User::factory(),
            'pokemon_id' => null,
            'species_id' => Species::factory(),
            'level'      => fake()->numberBetween(60, 100),
            'is_shiny'   => fake()->boolean(),
            'source'     => fake()->randomElement(CatchSource::cases()),
        ];
    }
}
