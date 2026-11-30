<?php

declare(strict_types=1);

use App\Trainers\Actions\ChallengeGymAction;
use App\Trainers\Exceptions\GymPokemonNotInPartyException;
use App\Trainers\Exceptions\GymTeamSizeException;
use App\Trainers\Exceptions\NotAGymLeaderException;
use Shared\Enums\BattleType;
use Shared\Models\Battle;
use Shared\Models\Move;
use Shared\Models\Pokemon;
use Shared\Models\Trainer;
use Shared\Models\TrainerPokemon;
use Shared\Models\User;

use function Pest\Laravel\assertDatabaseCount;

it('starts a gym battle with fewer chosen pokemon than the leader, in the chosen order', function () {
    $user   = User::factory()->create();
    $first  = Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create(['party_position' => 1]);
    $second = Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create(['party_position' => 2]);
    $leader = Trainer::factory()->gymLeader()->create();
    $tackle = Move::factory()->create();
    TrainerPokemon::factory()->for($leader)->count(3)->sequence(['position' => 1], ['position' => 2], ['position' => 3])->create(['move_slugs' => [$tackle->slug]]);

    $battle = new ChallengeGymAction()->handle($user, $leader, [$second->id, $first->id]);

    expect($battle->type)->toBe(BattleType::GYM)
        ->and($battle->state->trainerId)->toBe($leader->id)
        ->and(array_map(fn ($combatant) => $combatant->pokemonId, $battle->state->playerSide->combatants))->toBe([$second->id, $first->id]);
});

it('refuses no pokemon or more pokemon than the leader brings', function (int $chosenCount) {
    $user   = User::factory()->create();
    $party  = Pokemon::factory()->for($user)->inParty()->withActiveMoves()->count(3)->sequence(['party_position' => 1], ['party_position' => 2], ['party_position' => 3])->create();
    $leader = Trainer::factory()->gymLeader()->create();
    $tackle = Move::factory()->create();
    TrainerPokemon::factory()->for($leader)->count(2)->sequence(['position' => 1], ['position' => 2])->create(['move_slugs' => [$tackle->slug]]);

    try {
        new ChallengeGymAction()->handle($user, $leader, array_slice($party->modelKeys(), 0, $chosenCount));
    } finally {
        assertDatabaseCount(Battle::class, 0);
    }
})->with(['none' => [0], 'more than the leader' => [3]])->throws(GymTeamSizeException::class);

it('refuses pokemon outside the party', function () {
    $user   = User::factory()->create();
    $boxed  = Pokemon::factory()->for($user)->inBox()->withActiveMoves()->create();
    $leader = Trainer::factory()->gymLeader()->create();
    $tackle = Move::factory()->create();
    TrainerPokemon::factory()->for($leader)->create(['position' => 1, 'move_slugs' => [$tackle->slug]]);

    try {
        new ChallengeGymAction()->handle($user, $leader, [$boxed->id]);
    } finally {
        assertDatabaseCount(Battle::class, 0);
    }
})->throws(GymPokemonNotInPartyException::class);

it('refuses trainers that are not gym leaders', function () {
    $user  = User::factory()->create();
    $party = Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create(['party_position' => 1]);

    new ChallengeGymAction()->handle($user, Trainer::factory()->create(), [$party->id]);
})->throws(NotAGymLeaderException::class);
