<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;
use Shared\Models\Move;
use Shared\Models\Species;
use Shared\Models\Trainer;
use Shared\Models\TrainerPokemon;

final class TrainerSeeder extends Seeder
{
    /**
     * @var array<string, string>
     */
    private array $speciesIds = [];

    /**
     * @var array<string, string>
     */
    private array $moveIds = [];

    public function run(): void
    {
        $this->speciesIds = Species::query()->pluck('id', 'slug')->all();
        $this->moveIds    = Move::query()->where('is_z_move', false)->where('is_dynamax_move', false)->pluck('id', 'slug')->all();

        $trainers = json_decode((string) file_get_contents(__DIR__ . '/files/trainers.json'), true);

        foreach ($trainers as $trainerData) {
            $trainer = Trainer::create([
                'slug'          => $trainerData['id'],
                'name'          => $trainerData['name'],
                'trainer_class' => $trainerData['trainer_class'],
                'sprite'        => $trainerData['sprite'],
                'role'          => $trainerData['role'],
                'category'      => $trainerData['category'],
                'region'        => $trainerData['region'],
                'badge_name'    => $trainerData['badge_name'],
                'gym_type'      => $trainerData['gym_type'],
                'position'      => $trainerData['position'],
                'payout'        => $trainerData['payout'],
            ]);

            foreach (array_values($trainerData['team']) as $index => $pokemonData) {
                $this->createTeamMember($trainer, $pokemonData, $index + 1);
            }
        }
    }

    /**
     * @param  array{species: string, level: int, boost: int, is_shiny: bool, gender: string, moves: list<string>}  $pokemonData
     */
    private function createTeamMember(Trainer $trainer, array $pokemonData, int $position): void
    {
        throw_unless(
            isset($this->speciesIds[$pokemonData['species']]),
            RuntimeException::class,
            "Species [{$pokemonData['species']}] of trainer [{$trainer->slug}] does not exist.",
        );

        foreach ($pokemonData['moves'] as $moveSlug) {
            throw_unless(
                isset($this->moveIds[$moveSlug]),
                RuntimeException::class,
                "Move [{$moveSlug}] of trainer [{$trainer->slug}] does not exist or is a Z-Move or Dynamax move.",
            );
        }

        TrainerPokemon::create([
            'trainer_id' => $trainer->id,
            'species_id' => $this->speciesIds[$pokemonData['species']],
            'level'      => $pokemonData['level'],
            'boost'      => $pokemonData['boost'],
            'is_shiny'   => $pokemonData['is_shiny'],
            'gender'     => $pokemonData['gender'],
            'move_slugs' => $pokemonData['moves'],
            'position'   => $position,
        ]);
    }
}
