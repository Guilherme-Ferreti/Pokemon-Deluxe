<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Shared\Enums\BattleStatus;
use Shared\Enums\BattleType;
use Shared\Models\Battle;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\TowerRun;
use Shared\Models\User;
use Shared\ValueObjects\TowerTeamMember;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\travel;

it('redirects guests to login', function () {
    get(route('battle-tower.web.index'))->assertRedirectToRoute('auth.web.login.create');
});

it('shows the lobby with the stats and the party to pick from', function () {
    $user   = User::factory()->create(['best_tower_floor' => 37, 'battle_points' => 1_240]);
    $second = Pokemon::factory()->for($user)->inParty()->create(['party_position' => 2, 'level' => 12]);
    $leader = Pokemon::factory()->for($user)->inParty()->shiny()->create(['party_position' => 1, 'level' => 36]);
    Pokemon::factory()->for($user)->inBox()->create();

    actingAs($user)
        ->get(route('battle-tower.web.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BattleTower/pages/Tower/Index/index')
            ->where('bestFloor', 37)
            ->where('battlePoints', 1_240)
            ->where('topFloor', 1_000)
            ->where('teamSize', 6)
            ->where('activeRun', null)
            ->where('endedRun', null)
            ->has('party', 2)
            ->where('party.0.id', $leader->id)
            ->where('party.0.name', $leader->getDisplayName())
            ->where('party.0.isShiny', true)
            ->where('party.0.level', 36)
            ->where('party.1.id', $second->id)
            ->missing('boxPokemon'));
});

it('loads the Box pokemon for the picker on request, highest level first, filtered by name, without pokemon on trade hold', function () {
    $user    = User::factory()->create();
    $pikachu = Species::factory()->create(['name' => 'Pikachu']);
    $eevee   = Species::factory()->create(['name' => 'Eevee']);
    $low     = Pokemon::factory()->for($user)->for($pikachu)->inBox()->create(['level' => 10]);
    $high    = Pokemon::factory()->for($user)->for($pikachu)->inBox()->create(['level' => 50]);
    Pokemon::factory()->for($user)->for($eevee)->inBox()->create();
    Pokemon::factory()->for($user)->for($pikachu)->inParty()->create(['party_position' => 1]);
    Pokemon::factory()->for($pikachu)->inBox()->create();
    Pokemon::factory()->for($user)->for($pikachu)->onTradeHold()->create();

    actingAs($user)
        ->get(route('battle-tower.web.index', ['boxSearch' => 'pika']))
        ->assertInertia(fn (Assert $page) => $page
            ->reloadOnly('boxPokemon', fn (Assert $reload) => $reload
                ->has('boxPokemon', 2)
                ->where('boxPokemon.0.id', $high->id)
                ->where('boxPokemon.1.id', $low->id)));
});

it('shows the active run with its floor, checkpoint, opponents and the frozen team with hp', function () {
    $user    = User::factory()->create();
    $pokemon = Pokemon::factory()->for($user)->withActiveMoves()->count(6)->create(['level' => 40]);
    $run     = TowerRun::factory()->for($user)->withTeam($pokemon)->atFloor(38)->create(['battle_points_earned' => 52]);
    $run->update(['team' => $run->team->mapMembers(fn (TowerTeamMember $member) => $member->pokemonId === $pokemon[0]->id ? $member->withCurrentHp(0) : $member)]);
    $pokemon[1]->update(['level' => 45]);

    actingAs($user)
        ->get(route('battle-tower.web.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('activeRun.floor', 38)
            ->where('activeRun.floorsClimbed', 37)
            ->where('activeRun.battlePointsEarned', 52)
            ->where('activeRun.previousCheckpoint', 25)
            ->where('activeRun.nextCheckpoint', 45)
            ->where('activeRun.isCheckpointReached', false)
            ->where('activeRun.opponentLevel', 38)
            ->where('activeRun.opponentBoost', 0)
            ->where('activeRun.opponentTeamSize', 3)
            ->where('activeRun.isBattleOngoing', false)
            ->has('activeRun.team', 6)
            ->where('activeRun.team.0.pokemonId', $pokemon[0]->id)
            ->where('activeRun.team.0.currentHp', 0)
            ->where('activeRun.team.1.level', 40)
            ->where('activeRun.team.1.currentHp', $run->team->members[1]->maxHp)
            ->where('endedRun', null));
});

it('says when the last floor won was a checkpoint and when the run\'s battle is ongoing', function () {
    $user   = User::factory()->create();
    $battle = Battle::factory()->for($user)->create(['type' => BattleType::BATTLE_TOWER, 'status' => BattleStatus::ONGOING]);
    TowerRun::factory()->for($user)->atFloor(26)->create(['battle_id' => $battle->id]);

    actingAs($user)
        ->get(route('battle-tower.web.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('activeRun.isCheckpointReached', true)
            ->where('activeRun.isBattleOngoing', true));
});

it('shows the summary of a run that just ended with the xp and level-ups, and whether it set a new best', function (int $earlierFloor, bool $expectedNewBest) {
    $user    = User::factory()->create();
    $pokemon = Pokemon::factory()->for($user)->withActiveMoves()->count(6)->create(['level' => 40]);
    TowerRun::factory()->for($user)->ended()->atFloor($earlierFloor)->create();
    travel(1)->minutes();
    $run = TowerRun::factory()->for($user)->withTeam($pokemon)->ended()->atFloor(41)->create(['battle_points_earned' => 72]);
    $run->update(['team' => $run->team->mapMembers(fn (TowerTeamMember $member) => $member->withExperienceSaved(9_840)->withExperiencePaid(40, 49))]);

    actingAs($user)
        ->get(route('battle-tower.web.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('activeRun', null)
            ->where('endedRun.floor', 41)
            ->where('endedRun.floorsClimbed', 40)
            ->where('endedRun.battlePointsEarned', 72)
            ->where('endedRun.isNewBest', $expectedNewBest)
            ->has('endedRun.team', 6)
            ->where('endedRun.team.0.pokemonId', $pokemon[0]->id)
            ->where('endedRun.team.0.experienceEarned', 9_840)
            ->where('endedRun.team.0.fromLevel', 40)
            ->where('endedRun.team.0.toLevel', 49));
})->with([
    'beats the earlier best' => [30, true],
    'below the earlier best' => [60, false],
]);

it('stops showing the summary an hour after the run ended', function () {
    $user = User::factory()->create();
    TowerRun::factory()->for($user)->ended()->atFloor(5)->create();

    travel(61)->minutes();

    actingAs($user)
        ->get(route('battle-tower.web.index'))
        ->assertInertia(fn (Assert $page) => $page->where('endedRun', null));
});
