<?php

declare(strict_types=1);

use Shared\Enums\Region;
use Shared\Models\Move;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\Trainer;
use Shared\Models\TrainerPokemon;
use Shared\Models\TrainerVictory;
use Shared\Models\User;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user = User::factory()->create();

    $this->pikachu   = Pokemon::factory()->for($this->user)->inParty()->withActiveMoves()->for(Species::factory()->create(['name' => 'Pikachu']))->regular()->create(['party_position' => 1, 'level' => 30]);
    $this->bulbasaur = Pokemon::factory()->for($this->user)->inParty()->withActiveMoves()->for(Species::factory()->create(['name' => 'Bulbasaur']))->regular()->create(['party_position' => 2, 'level' => 32]);
    $this->squirtle  = Pokemon::factory()->for($this->user)->inParty()->withActiveMoves()->for(Species::factory()->create(['name' => 'Squirtle']))->regular()->create(['party_position' => 3, 'level' => 28]);

    $tackle = Move::factory()->create();

    $this->brock = Trainer::factory()->gymLeader(Region::KANTO, position: 1)->create(['name' => 'Brock', 'badge_name' => 'Boulder Badge', 'payout' => 2_000]);
    TrainerPokemon::factory()->for($this->brock)->for(Species::factory()->create(['name' => 'Geodude']))->create(['position' => 1, 'level' => 12, 'move_slugs' => [$tackle->slug]]);
    TrainerPokemon::factory()->for($this->brock)->for(Species::factory()->create(['name' => 'Onix']))->create(['position' => 2, 'level' => 14, 'move_slugs' => [$tackle->slug]]);

    $this->misty = Trainer::factory()->gymLeader(Region::KANTO, position: 2)->create(['name' => 'Misty', 'badge_name' => 'Cascade Badge']);
    TrainerPokemon::factory()->for($this->misty)->create(['position' => 1, 'level' => 18, 'move_slugs' => [$tackle->slug]]);

    TrainerVictory::factory()->for($this->user)->for($this->misty)->create();
});

it('shows the badge case without errors', function () {
    actingAs($this->user);

    visit(route('trainers.web.gyms.index'))
        ->assertNoSmoke()
        ->assertNoAccessibilityIssues()
        ->assertSeeIn('@page-header__title', 'Gyms')
        ->assertSeeIn('@gyms-region-tabs__badge-count-indicator', 'Badges 1 / 2')
        ->assertSeeIn('@gym-1-badge-tile--missing', 'Boulder Badge')
        ->assertSeeIn('@gym-2-badge-tile--won', 'Misty · won')
        ->assertSeeIn('@gym-badge-case', 'Cascade Badge')
        ->assertNoJavascriptErrors();
});

it('challenges a gym with a chosen team in the picking order', function () {
    actingAs($this->user);

    visit(route('trainers.web.gyms.index'))
        ->click('@gym-1-badge-tile--missing')
        ->assertSeeIn('@gym-challenge-dialog--details', 'Gym Leader Brock')
        ->assertSeeIn('@gym-challenge-dialog--details__rule-indicator', 'bring up to 2 Pokémon from your party.')
        ->click('@gym-challenge-dialog--details__challenge-button')
        ->click("@gym-team-picker__pokemon-{$this->squirtle->id}-checkbox")
        ->click("@gym-team-picker__pokemon-{$this->pikachu->id}-checkbox")
        ->assertSeeIn('@gym-challenge-dialog--team__chosen-count-indicator', '2 / 2 chosen')
        ->assertAttribute("@gym-team-picker__pokemon-{$this->bulbasaur->id}-checkbox", 'disabled', '')
        ->click('@gym-challenge-dialog--team__challenge-button')
        ->wait(1)
        ->assertPathIs('/battle')
        ->assertSee('Gym Leader Brock wants to battle!')
        ->assertSee('Go! Squirtle!')
        ->assertNoJavascriptErrors();
});

it('asks to confirm when bringing fewer pokemon than the leader', function () {
    actingAs($this->user);

    visit(route('trainers.web.gyms.index'))
        ->click('@gym-1-badge-tile--missing')
        ->click('@gym-challenge-dialog--details__challenge-button')
        ->click("@gym-team-picker__pokemon-{$this->bulbasaur->id}-checkbox")
        ->click('@gym-challenge-dialog--team__challenge-button')
        ->assertSeeIn('@gym-fewer-pokemon-dialog', 'Challenge with 1 of 2 Pokémon?')
        ->click('@gym-fewer-pokemon-dialog__challenge-button')
        ->wait(1)
        ->assertPathIs('/battle')
        ->assertSee('Go! Bulbasaur!')
        ->assertNoJavascriptErrors();
});
