<?php

declare(strict_types=1);

use App\Trainers\Actions\ContinueEliteFourRunAction;
use App\Trainers\Exceptions\EliteFourRunNotActiveException;
use Shared\Enums\BattleType;
use Shared\Enums\EliteFourRunStatus;
use Shared\Models\Battle;
use Shared\Models\EliteFourRun;
use Shared\Models\Move;
use Shared\Models\Pokemon;
use Shared\Models\Trainer;
use Shared\Models\TrainerPokemon;
use Shared\Models\User;

use function Pest\Laravel\assertDatabaseCount;

it('battles the stage\'s opponent with the party in party order and links the battle', function (int $stage, string $expectedOpponent) {
    $user   = User::factory()->create();
    $second = Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create(['party_position' => 2]);
    $first  = Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create(['party_position' => 1]);
    $tackle = Move::factory()->create();

    TrainerPokemon::factory()->for(Trainer::factory()->eliteFourMember(position: 1)->create(['name' => 'Lorelei']))->create(['move_slugs' => [$tackle->slug]]);
    TrainerPokemon::factory()->for(Trainer::factory()->eliteFourMember(position: 2)->create(['name' => 'Bruno']))->create(['move_slugs' => [$tackle->slug]]);
    TrainerPokemon::factory()->for(Trainer::factory()->champion()->create(['name' => 'Blue']))->create(['move_slugs' => [$tackle->slug]]);

    $run = EliteFourRun::factory()->for($user)->atStage($stage)->create();

    $battle = new ContinueEliteFourRunAction()->handle($run);

    expect($battle->type)->toBe(BattleType::ELITE_FOUR)
        ->and($battle->state->trainerName)->toBe($expectedOpponent)
        ->and($battle->state->healsAfter)->toBeTrue()
        ->and(array_map(fn ($combatant) => $combatant->pokemonId, $battle->state->playerSide->combatants))->toBe([$first->id, $second->id])
        ->and($run->fresh()?->battle_id)->toBe($battle->id);
})->with([
    'a member'     => [2, 'Elite Four Bruno'],
    'the Champion' => [5, 'Champion Blue'],
]);

it('refuses a run that has ended', function () {
    $user = User::factory()->create();
    Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create(['party_position' => 1]);
    $run = EliteFourRun::factory()->for($user)->ended(EliteFourRunStatus::LOST)->create();

    try {
        new ContinueEliteFourRunAction()->handle($run);
    } finally {
        assertDatabaseCount(Battle::class, 0);
    }
})->throws(EliteFourRunNotActiveException::class);
