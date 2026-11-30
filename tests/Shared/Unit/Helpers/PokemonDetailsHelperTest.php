<?php

declare(strict_types=1);

use Shared\Enums\PokemonGender;
use Shared\Enums\PokemonType;
use Shared\Helpers\PokemonDetailsHelper;
use Shared\Models\Move;
use Shared\Models\Pokeball;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\User;

it('presents everything about a pokemon for the details dialog', function () {
    $ash        = User::factory()->create(['name' => 'Ash']);
    $gible      = Species::factory()->create(['name' => 'Gible', 'types' => [PokemonType::DRAGON, PokemonType::GROUND]]);
    $ultraBall  = Pokeball::factory()->create(['name' => 'Ultra Ball', 'sprite' => 'https://example.com/ultra-ball.png']);
    $pokemon    = Pokemon::factory()->for(User::factory())->for($gible)->for($ultraBall)->shiny()->male()->boosted(30)->create(['level' => 48, 'original_user_id' => $ash->id]);
    $crunch     = Move::factory()->create(['name' => 'Crunch', 'type' => PokemonType::DARK, 'power' => 80, 'is_z_move' => false, 'is_dynamax_move' => false]);
    $earthquake = Move::factory()->create(['name' => 'Earthquake', 'type' => PokemonType::GROUND, 'power' => 100, 'is_z_move' => false, 'is_dynamax_move' => false]);
    $sandAttack = Move::factory()->create(['name' => 'Sand Attack', 'type' => PokemonType::GROUND, 'power' => null, 'is_z_move' => false, 'is_dynamax_move' => false]);
    $pokemon->knownMoves()->attach([
        $crunch->id     => ['slot' => 2],
        $earthquake->id => ['slot' => 1],
        $sandAttack->id => ['slot' => null],
    ]);
    $stats = $pokemon->getStats();

    $details = PokemonDetailsHelper::toProp($pokemon->fresh());

    expect($details)
        ->id->toBe($pokemon->id)
        ->name->toBe('Shiny Gible')
        ->frontSprite->toBe($pokemon->getDisplayFrontSprite())
        ->gender->toBe(PokemonGender::MALE)
        ->types->toBe([PokemonType::DRAGON, PokemonType::GROUND])
        ->isShiny->toBeTrue()
        ->level->toBe(48)
        ->boost->toBe(30)
        ->stats->toBe(['hp' => $stats->hp, 'attack' => round($stats->attack, 2), 'damageTaken' => round($stats->defense, 2)])
        ->pokeball->toBe(['name' => 'Ultra Ball', 'sprite' => 'https://example.com/ultra-ball.png'])
        ->originalTrainerName->toBe('Ash')
        ->and(array_column($details['activeMoves'], 'name'))->toBe(['Earthquake', 'Crunch'])
        ->and(array_column($details['knownMoves'], 'name'))->toBe(['Crunch', 'Earthquake', 'Sand Attack'])
        ->and($details['knownMoves'][2])->toBe([
            'id'            => $sandAttack->id,
            'name'          => 'Sand Attack',
            'type'          => PokemonType::GROUND,
            'power'         => null,
            'isZMove'       => false,
            'isDynamaxMove' => false,
        ]);
});

it('has no original trainer once that player is gone', function () {
    $pokemon = Pokemon::factory()->create(['original_user_id' => null]);

    expect(PokemonDetailsHelper::toProp($pokemon)['originalTrainerName'])->toBeNull();
});
