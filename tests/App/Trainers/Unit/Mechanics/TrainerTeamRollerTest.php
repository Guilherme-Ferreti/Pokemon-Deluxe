<?php

declare(strict_types=1);

use App\Trainers\Mechanics\TrainerTeamRoller;
use Shared\Enums\PokemonGender;
use Shared\Enums\PokemonGenderRate;
use Shared\Helpers\RandomHelper;
use Shared\Models\Species;

it('rolls a team of the given size from the species within the levels, with base moves and the boost', function () {
    $pidgey    = Species::factory()->withBaseMoves(6)->create(['gender_rate' => PokemonGenderRate::EQUAL])->load('baseMoves');
    $magnemite = Species::factory()->withBaseMoves(2)->create(['gender_rate' => PokemonGenderRate::GENDERLESS])->load('baseMoves');

    RandomHelper::fake([$pidgey, 31, false, true, $magnemite, 40, true]);

    $team = new TrainerTeamRoller()->roll(collect([$pidgey, $magnemite]), size: 2, minLevel: 30, maxLevel: 40, boost: 15);

    expect($team)->toHaveCount(2)
        ->and($team[0]->pokemon->species)->toBe($pidgey)
        ->and($team[0]->pokemon->level)->toBe(31)
        ->and($team[0]->pokemon->isShiny)->toBeFalse()
        ->and($team[0]->pokemon->gender)->toBe(PokemonGender::MALE)
        ->and($team[0]->boost)->toBe(15)
        ->and($team[0]->moveIds)->toBe(array_slice($pidgey->baseMoves->modelKeys(), 0, 4))
        ->and($team[1]->pokemon->species)->toBe($magnemite)
        ->and($team[1]->pokemon->level)->toBe(40)
        ->and($team[1]->pokemon->isShiny)->toBeTrue()
        ->and($team[1]->pokemon->gender)->toBe(PokemonGender::GENDERLESS)
        ->and($team[1]->moveIds)->toBe($magnemite->baseMoves->modelKeys());
});

it('refuses a team it cannot roll', function (int $speciesCount, int $size, int $minLevel, int $maxLevel) {
    $species = Species::factory()->count($speciesCount)->make();

    new TrainerTeamRoller()->roll($species, $size, $minLevel, $maxLevel);
})->with([
    'no species'           => [0, 3, 10, 20],
    'no pokemon'           => [1, 0, 10, 20],
    'level range reversed' => [1, 3, 20, 10],
    'level zero'           => [1, 3, 0, 10],
])->throws(InvalidArgumentException::class);
