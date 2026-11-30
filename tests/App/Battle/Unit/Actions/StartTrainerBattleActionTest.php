<?php

declare(strict_types=1);

use App\Battle\Actions\StartTrainerBattleAction;
use App\Battle\Exceptions\BattleAlreadyInProgressException;
use App\Battle\ValueObjects\OpponentPokemon;
use App\Pokemon\Exceptions\PokemonOnTradeHoldException;
use App\Pokemon\Mechanics\StatsCalculator;
use App\Pokemon\ValueObjects\NewPokemon;
use Shared\Enums\BattleLogKind;
use Shared\Enums\BattleStatus;
use Shared\Enums\BattleType;
use Shared\Enums\PokemonGender;
use Shared\Enums\PokemonGenderRate;
use Shared\Enums\PokemonType;
use Shared\Models\Battle;
use Shared\Models\Move;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\Trainer;
use Shared\Models\TrainerPokemon;
use Shared\Models\User;
use Shared\ValueObjects\BattleLogEntry;
use Shared\ValueObjects\Combatant;

use function Pest\Laravel\assertDatabaseCount;

it('starts a trainer battle with the party in party order against the trainer team in order', function () {
    $user    = User::factory()->create();
    $pikachu = Species::factory()->create(['name' => 'Pikachu', 'types' => [PokemonType::ELECTRIC]]);
    $geodude = Species::factory()->create(['name' => 'Geodude', 'types' => [PokemonType::ROCK, PokemonType::GROUND]]);
    $onix    = Species::factory()->create(['name' => 'Onix', 'types' => [PokemonType::ROCK, PokemonType::GROUND], 'gender_rate' => PokemonGenderRate::EQUAL]);
    $tackle  = Move::factory()->create(['slug' => 'tackle']);
    $bind    = Move::factory()->create(['slug' => 'bind']);

    $secondPartyPokemon = Pokemon::factory()->for($user)->for($pikachu)->inParty()->withActiveMoves(2)->create(['party_position' => 2]);
    $firstPartyPokemon  = Pokemon::factory()->for($user)->for($pikachu)->inParty()->withActiveMoves(2)->create(['party_position' => 1, 'is_shiny' => false]);

    $trainer = Trainer::factory()->create(['name' => 'Bob', 'trainer_class' => 'Hiker']);
    TrainerPokemon::factory()->for($trainer)->for($onix)->create(['position' => 2, 'level' => 25, 'boost' => 10, 'is_shiny' => true, 'gender' => PokemonGender::FEMALE, 'move_slugs' => ['bind', 'tackle']]);
    TrainerPokemon::factory()->for($trainer)->for($geodude)->create(['position' => 1, 'level' => 20, 'boost' => 0, 'move_slugs' => ['tackle']]);

    $battle = new StartTrainerBattleAction()->handle($user, BattleType::TRAINER, $trainer->team->all(), $trainer);

    $state     = $battle->fresh()?->state;
    $opponents = $state->opponentSide->combatants ?? [];

    expect($battle->type)->toBe(BattleType::TRAINER)
        ->and($battle->status)->toBe(BattleStatus::ONGOING)
        ->and($state?->trainerId)->toBe($trainer->id)
        ->and($state?->trainerName)->toBe('Hiker Bob')
        ->and($state?->healsAfter)->toBeTrue()
        ->and($state?->log)->toEqual([
            new BattleLogEntry(0, BattleLogKind::INFO, 'Hiker Bob wants to battle!'),
            new BattleLogEntry(0, BattleLogKind::EVENT, 'Hiker Bob sent out Geodude!'),
            new BattleLogEntry(0, BattleLogKind::EVENT, 'Go! Pikachu!'),
        ])
        ->and(array_map(fn (Combatant $combatant) => $combatant->pokemonId, $state->playerSide->combatants ?? []))->toBe([$firstPartyPokemon->id, $secondPartyPokemon->id])
        ->and(array_map(fn (Combatant $combatant) => $combatant->speciesId, $opponents))->toBe([$geodude->id, $onix->id])
        ->and($state?->opponentSide->activeIndex)->toBe(0)
        ->and($opponents[0]->hasEnteredField)->toBeTrue()
        ->and($opponents[1]->hasEnteredField)->toBeFalse()
        ->and($opponents[1]->pokemonId)->toBeNull()
        ->and($opponents[1]->level)->toBe(25)
        ->and($opponents[1]->boost)->toBe(10)
        ->and($opponents[1]->isShiny)->toBeTrue()
        ->and($opponents[1]->gender)->toBe(PokemonGender::FEMALE)
        ->and($opponents[1]->types)->toBe([PokemonType::ROCK, PokemonType::GROUND])
        ->and($opponents[1]->moveIds)->toBe([$bind->id, $tackle->id])
        ->and($opponents[1]->maxHp)->toBe(new StatsCalculator()->calculate(25, boost: 10, isShiny: true)->hp)
        ->and($opponents[1]->currentHp)->toBe($opponents[1]->maxHp);
});

it('puts the chosen pokemon in the chosen order against a generated team, without a trainer', function () {
    $user    = User::factory()->create();
    $pidgey  = Species::factory()->create(['name' => 'Pidgey', 'gender_rate' => PokemonGenderRate::EQUAL]);
    $tackle  = Move::factory()->create();
    $boxed   = Pokemon::factory()->for($user)->inBox()->withActiveMoves()->create();
    $inParty = Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create(['party_position' => 1]);

    $battle = new StartTrainerBattleAction()->handle(
        $user,
        BattleType::BATTLE_TOWER,
        [new OpponentPokemon(new NewPokemon($pidgey, level: 40, isShiny: false, gender: PokemonGender::MALE), boost: 5, moveIds: [$tackle->id])],
        trainer: null,
        playerPokemonIds: [$boxed->id, $inParty->id],
        healsAfter: false,
    );

    $state = $battle->fresh()?->state;

    expect(array_map(fn (Combatant $combatant) => $combatant->pokemonId, $state->playerSide->combatants ?? []))->toBe([$boxed->id, $inParty->id])
        ->and($state?->trainerId)->toBeNull()
        ->and($state?->healsAfter)->toBeFalse()
        ->and($state?->opponentSide->activeCombatant()->boost)->toBe(5)
        ->and($state?->opponentSide->activeCombatant()->moveIds)->toBe([$tackle->id]);
});

it('refuses another player\'s pokemon', function () {
    $user    = User::factory()->create();
    $trainer = Trainer::factory()->create();
    $team    = TrainerPokemon::factory()->for($trainer)->count(1)->create(['move_slugs' => [Move::factory()->create()->slug]]);

    new StartTrainerBattleAction()->handle($user, BattleType::TRAINER, $team->all(), $trainer, playerPokemonIds: [Pokemon::factory()->withActiveMoves()->create()->id]);
})->throws(InvalidArgumentException::class, 'do not belong to the player');

it('refuses a wild battle type', function () {
    new StartTrainerBattleAction()->handle(User::factory()->create(), BattleType::WILD, [TrainerPokemon::factory()->create()], trainer: null);
})->throws(InvalidArgumentException::class, 'A trainer battle cannot be a wild battle.');

it('refuses to start while another battle is ongoing', function () {
    $user    = User::factory()->create();
    $trainer = Trainer::factory()->create();
    $team    = TrainerPokemon::factory()->for($trainer)->count(1)->create(['move_slugs' => [Move::factory()->create()->slug]]);

    Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create(['party_position' => 1]);
    Battle::factory()->for($user)->create(['status' => BattleStatus::ONGOING]);

    try {
        new StartTrainerBattleAction()->handle($user, BattleType::TRAINER, $team->all(), $trainer);
    } finally {
        assertDatabaseCount(Battle::class, 1);
    }
})->throws(BattleAlreadyInProgressException::class);

it('refuses a chosen pokemon on trade hold', function () {
    $user    = User::factory()->create();
    $trainer = Trainer::factory()->create();
    $team    = TrainerPokemon::factory()->for($trainer)->count(1)->create(['move_slugs' => [Move::factory()->create()->slug]]);
    $held    = Pokemon::factory()->for($user)->withActiveMoves()->onTradeHold()->create();

    try {
        new StartTrainerBattleAction()->handle($user, BattleType::TRAINER, $team->all(), $trainer, playerPokemonIds: [$held->id]);
    } finally {
        assertDatabaseCount(Battle::class, 0);
    }
})->throws(PokemonOnTradeHoldException::class);
