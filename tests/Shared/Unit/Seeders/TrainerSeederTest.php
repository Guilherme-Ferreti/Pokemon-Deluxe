<?php

declare(strict_types=1);

use Database\Seeders\EvolutionItemSeeder;
use Database\Seeders\MoveSeeder;
use Database\Seeders\SpeciesSeeder;
use Database\Seeders\TrainerSeeder;
use Shared\Enums\PokemonGender;
use Shared\Enums\Region;
use Shared\Enums\TrainerCategory;
use Shared\Enums\TrainerRole;
use Shared\Models\Species;
use Shared\Models\Trainer;

use function Pest\Laravel\seed;

it('loads a trainer with its team in order', function () {
    seed([EvolutionItemSeeder::class, MoveSeeder::class, SpeciesSeeder::class, TrainerSeeder::class]);

    $bob = Trainer::query()->where('slug', 'hiker-bob')->firstOrFail();

    expect($bob->name)->toBe('Bob')
        ->and($bob->trainer_class)->toBe('Hiker')
        ->and($bob->role)->toBe(TrainerRole::TRAINER)
        ->and($bob->category)->toBe(TrainerCategory::OUTDOORS)
        ->and($bob->region)->toBeNull()
        ->and($bob->payout)->toBe(1_800)
        ->and($bob->team->pluck('species.slug')->all())->toBe(['geodude', 'machop', 'onix'])
        ->and($bob->team->pluck('position')->all())->toBe([1, 2, 3])
        ->and($bob->team->first()?->level)->toBe(20)
        ->and($bob->team->first()?->gender)->toBe(PokemonGender::MALE)
        ->and($bob->team->first()?->move_slugs)->toBe(['tackle', 'mud-slap', 'rock-throw', 'magnitude']);
});

it('gives every region 8 gym leaders, 4 Elite Four members and 1 Champion at their levels', function () {
    seed([EvolutionItemSeeder::class, MoveSeeder::class, SpeciesSeeder::class, TrainerSeeder::class]);

    $trainers = Trainer::query()->with('team')->whereNotNull('region')->get();

    foreach (Region::cases() as $region) {
        $regionTrainers = $trainers->where('region', $region);
        $gymLeaders     = $regionTrainers->where('role', TrainerRole::GYM_LEADER)->sortBy('position');

        expect($gymLeaders->pluck('position')->all())->toBe([1, 2, 3, 4, 5, 6, 7, 8])
            ->and($gymLeaders->pluck('gym_type')->unique())->toHaveCount(8)
            ->and($gymLeaders->pluck('badge_name')->filter())->toHaveCount(8)
            ->and($regionTrainers->where('role', TrainerRole::ELITE_FOUR)->pluck('position')->sort()->values()->all())->toBe([1, 2, 3, 4])
            ->and($regionTrainers->where('role', TrainerRole::CHAMPION))->toHaveCount(1);

        foreach ($gymLeaders as $gymLeader) {
            $lowestLevel = 6 * $gymLeader->position + 6;

            expect($gymLeader->team->pluck('level')->min())->toBeGreaterThanOrEqual($lowestLevel)
                ->and($gymLeader->team->pluck('level')->max())->toBeLessThanOrEqual($lowestLevel + 3);
        }
    }

    $eliteFourAndChampions = $trainers->whereIn('role', [TrainerRole::ELITE_FOUR, TrainerRole::CHAMPION]);

    expect($eliteFourAndChampions->pluck('payout')->unique()->all())->toBe([0])
        ->and($eliteFourAndChampions->where('role', TrainerRole::ELITE_FOUR)->flatMap->team->pluck('boost')->unique()->all())->toBe([10])
        ->and($eliteFourAndChampions->where('role', TrainerRole::CHAMPION)->flatMap->team->pluck('boost')->unique()->all())->toBe([20]);
});

it('fails the seed when a team member\'s species does not exist', function () {
    seed([EvolutionItemSeeder::class, MoveSeeder::class]);

    Species::factory()->create(['slug' => 'machop']);

    seed(TrainerSeeder::class);
})->throws(RuntimeException::class, 'Species [geodude] of trainer [hiker-bob] does not exist.');
