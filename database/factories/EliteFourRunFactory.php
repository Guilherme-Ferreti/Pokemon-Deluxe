<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Shared\Enums\EliteFourRunStatus;
use Shared\Enums\Region;
use Shared\Models\EliteFourRun;
use Shared\Models\User;

/**
 * @extends Factory<EliteFourRun>
 */
final class EliteFourRunFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id'        => User::factory(),
            'battle_id'      => null,
            'region'         => Region::KANTO,
            'stage'          => 1,
            'status'         => EliteFourRunStatus::ACTIVE,
            'champion_prize' => 0,
        ];
    }

    public function atStage(int $stage): static
    {
        return $this->state(['stage' => $stage]);
    }

    public function ended(EliteFourRunStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
