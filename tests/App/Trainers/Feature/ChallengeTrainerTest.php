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
    $this->trainer = Trainer::factory()->create();

    TrainerPokemon::factory()->for($this->trainer)->create(['move_slugs' => [Move::factory()->create()->slug]]);
});

it('redirects guests to login', function () {
    post(route('trainers.web.challenge', $this->trainer))->assertRedirectToRoute('auth.web.login.create');
});

it('starts a battle against the trainer and opens it', function () {
    $user = User::factory()->create();
    Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create(['party_position' => 1]);

    actingAs($user)
        ->post(route('trainers.web.challenge', $this->trainer))
        ->assertRedirectToRoute('battle.web.show');

    $battle = Battle::query()->sole();

    expect($battle->type)->toBe(BattleType::TRAINER)
        ->and($battle->state->trainerId)->toBe($this->trainer->id);
});

it('refuses while another battle is in progress', function () {
    $user = User::factory()->create();
    Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create(['party_position' => 1]);
    Battle::factory()->for($user)->create(['status' => BattleStatus::ONGOING]);

    actingAs($user)
        ->from(route('trainers.web.index'))
        ->post(route('trainers.web.challenge', $this->trainer))
        ->assertRedirect(route('trainers.web.index'))
        ->assertInertiaFlash('toast.type', 'warning');

    assertDatabaseCount(Battle::class, 1);
});

it('refuses a gym leader', function () {
    $user      = User::factory()->create();
    $gymLeader = Trainer::factory()->gymLeader()->create();
    Pokemon::factory()->for($user)->inParty()->withActiveMoves()->create(['party_position' => 1]);

    actingAs($user)
        ->from(route('trainers.web.index'))
        ->post(route('trainers.web.challenge', $gymLeader))
        ->assertRedirect(route('trainers.web.index'))
        ->assertInertiaFlash('toast.message', 'Gym leaders, the Elite Four and Champions are challenged from the Gyms page.');

    assertDatabaseCount(Battle::class, 0);
});
