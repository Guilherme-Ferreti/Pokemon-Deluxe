<?php

declare(strict_types=1);

use App\Trainers\Actions\ChallengeTrainerAction;
use App\Trainers\Exceptions\TrainerNotChallengeableException;
use Shared\Enums\BattleType;
use Shared\Models\Battle;
use Shared\Models\Move;
use Shared\Models\Pokemon;
use Shared\Models\Trainer;
use Shared\Models\TrainerPokemon;
use Shared\Models\User;

use function Pest\Laravel\assertDatabaseCount;

it('starts a trainer battle against the trainer\'s team with the party', function () {
    $user         = User::factory()->create();
    $partyPokemon = Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create(['party_position' => 1]);
    $trainer      = Trainer::factory()->create();
    $tackle       = Move::factory()->create();
    $secondMember = TrainerPokemon::factory()->for($trainer)->create(['position' => 2, 'move_slugs' => [$tackle->slug]]);
    $firstMember  = TrainerPokemon::factory()->for($trainer)->create(['position' => 1, 'move_slugs' => [$tackle->slug]]);

    $battle = new ChallengeTrainerAction()->handle($user, $trainer);

    expect($battle->type)->toBe(BattleType::TRAINER)
        ->and($battle->state->trainerId)->toBe($trainer->id)
        ->and($battle->state->playerSide->activeCombatant()->pokemonId)->toBe($partyPokemon->id)
        ->and($battle->state->opponentSide->combatants[0]->speciesId)->toBe($firstMember->species_id)
        ->and($battle->state->opponentSide->combatants[1]->speciesId)->toBe($secondMember->species_id);
});

it('refuses gym leaders, the Elite Four and Champions', function () {
    $user = User::factory()->create();
    Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create(['party_position' => 1]);

    try {
        new ChallengeTrainerAction()->handle($user, Trainer::factory()->gymLeader()->create());
    } finally {
        assertDatabaseCount(Battle::class, 0);
    }
})->throws(TrainerNotChallengeableException::class);
