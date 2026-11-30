<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Shared\Enums\TowerRunStatus;
use Shared\Models\Pokemon;
use Shared\Models\TowerRun;
use Shared\Models\User;
use Shared\ValueObjects\TowerTeam;
use Shared\ValueObjects\TowerTeamMember;

/**
 * @extends Factory<TowerRun>
 */
final class TowerRunFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id'              => User::factory(),
            'battle_id'            => null,
            'status'               => TowerRunStatus::ACTIVE,
            'floor'                => 1,
            'team'                 => fn (array $attributes) => $this->teamOfNewPokemon((string) $attributes['user_id']),
            'battle_points_earned' => 0,
        ];
    }

    public function atFloor(int $floor): static
    {
        return $this->state(['floor' => $floor]);
    }

    public function ended(): static
    {
        return $this->state(['status' => TowerRunStatus::ENDED]);
    }

    /**
     * @param  iterable<Pokemon>  $pokemon
     */
    public function withTeam(iterable $pokemon): static
    {
        $members = [];

        foreach ($pokemon as $teamMember) {
            $members[] = TowerTeamMember::fromPokemon($teamMember->loadMissing('species', 'activeMoves'));
        }

        return $this->state(['team' => new TowerTeam($members)]);
    }

    private function teamOfNewPokemon(string $userId): TowerTeam
    {
        $pokemon = Pokemon::factory()->count(6)->withActiveMoves()->create(['user_id' => $userId]);

        return new TowerTeam(array_values($pokemon->load('species', 'activeMoves')->map(TowerTeamMember::fromPokemon(...))->all()));
    }
}
