<?php

declare(strict_types=1);

use App\Battle\Exceptions\EmptyPartyException;
use App\Exploration\Actions\BattleEncounterAction;
use App\Exploration\Exceptions\NoEncounterException;
use Shared\Enums\Area;
use Shared\Enums\BattleStatus;
use Shared\Enums\BattleType;
use Shared\Enums\PokemonGender;
use Shared\Enums\PokemonGenderRate;
use Shared\Models\Battle;
use Shared\Models\Encounter;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\User;
use Shared\ValueObjects\Combatant;
use Shared\ValueObjects\EncounterTrainerPokemon;
use Shared\ValueObjects\EncounterTrainerTeam;

use function Pest\Laravel\assertDatabaseCount;

it('starts a wild battle against the encounter and deletes it', function () {
    $user    = User::factory()->create();
    $species = Species::factory()->withBaseMoves()->create(['gender_rate' => PokemonGenderRate::EQUAL]);
    Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create();
    Encounter::factory()->for($user)->for($species)->create([
        'area'     => Area::FOREST,
        'level'    => 9,
        'is_shiny' => true,
        'gender'   => PokemonGender::FEMALE,
    ]);

    $battle = new BattleEncounterAction()->handle($user);

    $state         = $battle->fresh()?->state;
    $wildCombatant = $state?->opponentSide->activeCombatant();

    expect($battle->type)->toBe(BattleType::WILD)
        ->and($battle->status)->toBe(BattleStatus::ONGOING)
        ->and($state?->area)->toBe(Area::FOREST)
        ->and($wildCombatant?->speciesId)->toBe($species->id)
        ->and($wildCombatant?->level)->toBe(9)
        ->and($wildCombatant?->isShiny)->toBeTrue()
        ->and($wildCombatant?->gender)->toBe(PokemonGender::FEMALE);
    assertDatabaseCount(Battle::class, 1);
    assertDatabaseCount(Encounter::class, 0);
});

it('starts a trainer battle against a trainer encounter and deletes it', function () {
    $user     = User::factory()->create();
    $caterpie = Species::factory()->withBaseMoves(5)->create(['name' => 'Caterpie', 'gender_rate' => PokemonGenderRate::EQUAL]);
    $weedle   = Species::factory()->withBaseMoves(1)->create(['name' => 'Weedle', 'gender_rate' => PokemonGenderRate::EQUAL]);
    Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create();
    Encounter::factory()->for($user)->trainer(new EncounterTrainerTeam([
        new EncounterTrainerPokemon(speciesId: $caterpie->id, level: 4, isShiny: false, gender: PokemonGender::MALE),
        new EncounterTrainerPokemon(speciesId: $weedle->id, level: 9, isShiny: true, gender: PokemonGender::FEMALE),
    ]))->create(['area' => Area::FOREST, 'trainer_class' => 'Bug Catcher', 'trainer_name' => 'Sam', 'payout' => 650]);

    $battle = new BattleEncounterAction()->handle($user);

    $state     = $battle->fresh()?->state;
    $opponents = $state->opponentSide->combatants ?? [];

    expect($battle->type)->toBe(BattleType::TRAINER)
        ->and($state?->trainerId)->toBeNull()
        ->and($state?->trainerName)->toBe('Bug Catcher Sam')
        ->and($state?->trainerPayout)->toBe(650)
        ->and($state?->log[0]->text)->toBe('Bug Catcher Sam wants to battle!')
        ->and(array_map(fn (Combatant $combatant) => [$combatant->speciesId, $combatant->level, $combatant->isShiny, $combatant->gender, $combatant->boost], $opponents))->toBe([
            [$caterpie->id, 4, false, PokemonGender::MALE, 0],
            [$weedle->id, 9, true, PokemonGender::FEMALE, 0],
        ])
        ->and($opponents[0]->moveIds)->toHaveCount(4)
        ->and($opponents[1]->moveIds)->toBe($weedle->baseMoves()->pluck('moves.id')->all())
        ->and($opponents[0]->moveIds)->each->toBeIn($caterpie->baseMoves()->pluck('moves.id')->all());
    assertDatabaseCount(Encounter::class, 0);
});

it('refuses to battle without an encounter', function () {
    $user = User::factory()->create();
    Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create();

    expect(fn () => new BattleEncounterAction()->handle($user))->toThrow(NoEncounterException::class);

    assertDatabaseCount(Battle::class, 0);
});

it('keeps the encounter when the battle cannot start', function () {
    $user = User::factory()->create();
    Encounter::factory()->for($user)->create();

    expect(fn () => new BattleEncounterAction()->handle($user))->toThrow(EmptyPartyException::class);

    assertDatabaseCount(Battle::class, 0);
    assertDatabaseCount(Encounter::class, 1);
});
