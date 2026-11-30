<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            PokeballSeeder::class,
            EvolutionItemSeeder::class,
            SpecialItemSeeder::class,
            AchievementSeeder::class,
            MoveSeeder::class,
            SpeciesSeeder::class,
            SpeciesEvolutionStageSeeder::class,
            SpeciesBaseMovesSeeder::class,
            TrainerSeeder::class,
            UserSeeder::class,
            TradingSeeder::class,
        ]);
    }
}
