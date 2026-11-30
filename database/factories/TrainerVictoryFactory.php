<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Shared\Models\Trainer;
use Shared\Models\TrainerVictory;
use Shared\Models\User;

/**
 * @extends Factory<TrainerVictory>
 */
final class TrainerVictoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id'      => User::factory(),
            'trainer_id'   => Trainer::factory(),
            'wins'         => 1,
            'first_won_at' => now(),
        ];
    }
}
