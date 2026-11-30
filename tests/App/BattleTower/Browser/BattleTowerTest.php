<?php

declare(strict_types=1);

use App\BattleTower\Actions\ClimbTowerFloorAction;
use Shared\Enums\BattleStatus;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\TowerRun;
use Shared\Models\User;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user = User::factory()->create();

    $this->team = collect(['Pikachu', 'Eevee', 'Onix', 'Lapras', 'Gible', 'Scizor'])->map(fn (string $name, int $index) => Pokemon::factory()
        ->for($this->user)
        ->for(Species::factory()->create(['name' => $name]))
        ->inParty()
        ->regular()
        ->withActiveMoves()
        ->create(['party_position' => $index + 1, 'level' => 40]));

    Species::factory()->withBaseMoves()->create(['name' => 'Rattata', 'is_legendary' => false, 'is_mythical' => false]);
});

it('picks and reorders a team in the lobby, then starts a run', function () {
    actingAs($this->user);

    $page = visit(route('battle-tower.web.index'))
        ->assertNoSmoke()
        ->assertPresent('@tower-lobby-card')
        ->click('@tower-lobby-card__choose-team-button')
        ->assertSeeIn('@tower-team-picker-dialog__count-indicator', '0 / 6 chosen');

    foreach ($this->team as $pokemon) {
        $page->click("@tower-pokemon-choice-list__pokemon-{$pokemon->id}-checkbox");
    }

    $page->assertSeeIn('@tower-team-picker-dialog__count-indicator', '6 / 6 chosen')
        ->click('@tower-team-picker-dialog__use-team-button')
        ->assertSeeIn('@tower-lobby-card__slot-1-item', 'Pikachu')
        ->click('@tower-lobby-card__slot-2-item__move-earlier-button')
        ->assertSeeIn('@tower-lobby-card__slot-1-item', 'Eevee')
        ->assertSeeIn('@tower-lobby-card__slot-2-item', 'Pikachu')
        ->click('@tower-lobby-card__start-run-button')
        ->wait(1)
        ->assertSeeIn('@tower-run-card__floor-indicator', '1')
        ->assertSeeIn('@tower-run-card__member-1-item', 'Eevee')
        ->assertNoJavascriptErrors();

    expect(TowerRun::query()->sole()->team->pokemonIds())->toBe([
        $this->team[1]->id, $this->team[0]->id, $this->team[2]->id, $this->team[3]->id, $this->team[4]->id, $this->team[5]->id,
    ]);
});

it('reorders the team between floors and climbs one floor', function () {
    $run = TowerRun::factory()->for($this->user)->withTeam($this->team)->atFloor(3)->create();

    actingAs($this->user);

    visit(route('battle-tower.web.index'))
        ->assertNoSmoke()
        ->assertSeeIn('@tower-run-card__member-1-item', 'Pikachu')
        ->click('@tower-run-card__member-1-item__move-later-button')
        ->wait(1)
        ->assertSeeIn('@tower-run-card__member-1-item', 'Eevee')
        ->click('@tower-run-card__next-battle-button')
        ->wait(1)
        ->assertPathIs('/battle')
        ->assertSee('Go! Eevee!')
        ->assertNoJavascriptErrors();

    expect($run->fresh()?->team->pokemonIds()[0])->toBe($this->team[1]->id);
});

it('leads back to the Tower from the battle end screen', function () {
    $run    = TowerRun::factory()->for($this->user)->withTeam($this->team)->create();
    $battle = new ClimbTowerFloorAction()->handle($run);
    $battle->update(['status' => BattleStatus::WON]);

    actingAs($this->user);

    visit(route('battle.web.show'))
        ->click('@battle-result-card__back-to-tower-link')
        ->wait(1)
        ->assertPathIs('/battle-tower')
        ->assertNoJavascriptErrors();
});
