<?php

declare(strict_types=1);

use Shared\Enums\BattleStatus;
use Shared\Enums\BattleType;
use Shared\Models\Battle;
use Shared\Models\Move;
use Shared\Models\Pokemon;
use Shared\Models\Trainer;
use Shared\Models\TrainerPokemon;
use Shared\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\post;

beforeEach(function () {
    $this->leader = Trainer::factory()->gymLeader()->create();

    TrainerPokemon::factory()->for($this->leader)->count(2)->sequence(['position' => 1], ['position' => 2])->create(['move_slugs' => [Move::factory()->create()->slug]]);
});

it('redirects guests to login', function () {
    post(route('trainers.web.gyms.challenge', $this->leader))->assertRedirectToRoute('auth.web.login.create');
});

it('starts a gym battle with the chosen pokemon and opens it', function () {
    $user   = User::factory()->create();
    $first  = Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create(['party_position' => 1]);
    $second = Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create(['party_position' => 2]);

    actingAs($user)
        ->post(route('trainers.web.gyms.challenge', $this->leader), ['pokemonIds' => [$second->id, $first->id]])
        ->assertRedirectToRoute('battle.web.show');

    $battle = Battle::query()->sole();

    expect($battle->type)->toBe(BattleType::GYM)
        ->and($battle->state->trainerId)->toBe($this->leader->id)
        ->and($battle->state->playerSide->activeCombatant()->pokemonId)->toBe($second->id);
});

it('refuses invalid pokemon lists', function (mixed $pokemonIds) {
    $user = User::factory()->create();

    actingAs($user)
        ->post(route('trainers.web.gyms.challenge', $this->leader), ['pokemonIds' => $pokemonIds])
        ->assertInvalid('pokemonIds');

    assertDatabaseCount(Battle::class, 0);
})->with([
    'missing'    => [null],
    'empty'      => [[]],
    'not a list' => ['pokemon-id'],
]);

it('refuses the same pokemon twice', function () {
    $user    = User::factory()->create();
    $pokemon = Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create(['party_position' => 1]);

    actingAs($user)
        ->post(route('trainers.web.gyms.challenge', $this->leader), ['pokemonIds' => [$pokemon->id, $pokemon->id]])
        ->assertInvalid('pokemonIds.0');

    assertDatabaseCount(Battle::class, 0);
});

it('warns when the player brings more pokemon than the leader', function () {
    $user  = User::factory()->create();
    $party = Pokemon::factory()->for($user)->inParty()->withActiveMoves()->count(3)->sequence(['party_position' => 1], ['party_position' => 2], ['party_position' => 3])->create();

    actingAs($user)
        ->from(route('trainers.web.gyms.index'))
        ->post(route('trainers.web.gyms.challenge', $this->leader), ['pokemonIds' => $party->modelKeys()])
        ->assertRedirect(route('trainers.web.gyms.index'))
        ->assertInertiaFlash('toast.message', 'Choose 1 to 2 Pokémon for this gym.');

    assertDatabaseCount(Battle::class, 0);
});

it('warns about another player\'s pokemon', function () {
    $user = User::factory()->create();
    Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create(['party_position' => 1]);
    $otherPokemon = Pokemon::factory()->inParty()->withActiveMoves()->create(['party_position' => 1]);

    actingAs($user)
        ->from(route('trainers.web.gyms.index'))
        ->post(route('trainers.web.gyms.challenge', $this->leader), ['pokemonIds' => [$otherPokemon->id]])
        ->assertRedirect(route('trainers.web.gyms.index'))
        ->assertInertiaFlash('toast.message', 'Gym battles only take Pokémon from your party.');

    assertDatabaseCount(Battle::class, 0);
});

it('warns while another battle is in progress', function () {
    $user    = User::factory()->create();
    $pokemon = Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create(['party_position' => 1]);
    Battle::factory()->for($user)->create(['status' => BattleStatus::ONGOING]);

    actingAs($user)
        ->from(route('trainers.web.gyms.index'))
        ->post(route('trainers.web.gyms.challenge', $this->leader), ['pokemonIds' => [$pokemon->id]])
        ->assertRedirect(route('trainers.web.gyms.index'))
        ->assertInertiaFlash('toast.type', 'warning');

    assertDatabaseCount(Battle::class, 1);
});

it('warns when the trainer is not a gym leader', function () {
    $user    = User::factory()->create();
    $pokemon = Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create(['party_position' => 1]);

    actingAs($user)
        ->from(route('trainers.web.gyms.index'))
        ->post(route('trainers.web.gyms.challenge', Trainer::factory()->create()), ['pokemonIds' => [$pokemon->id]])
        ->assertRedirect(route('trainers.web.gyms.index'))
        ->assertInertiaFlash('toast.message', 'Only gym leaders can be challenged to a gym battle.');

    assertDatabaseCount(Battle::class, 0);
});
