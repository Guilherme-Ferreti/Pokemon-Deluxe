<?php

declare(strict_types=1);

use Shared\Enums\BattleStatus;
use Shared\Enums\TrainerCategory;
use Shared\Models\Battle;
use Shared\Models\Move;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\Trainer;
use Shared\Models\TrainerPokemon;
use Shared\Models\User;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user = User::factory()->create();

    Pokemon::factory()->for($this->user)->inParty()->withActiveMoves()->create(['party_position' => 1, 'level' => 30]);

    $tackle = Move::factory()->create();

    $this->bob = Trainer::factory()->create(['name' => 'Bob', 'trainer_class' => 'Hiker', 'category' => TrainerCategory::OUTDOORS, 'payout' => 1_800]);
    TrainerPokemon::factory()->for($this->bob)->for(Species::factory()->create(['name' => 'Geodude']))->create(['position' => 1, 'level' => 20, 'move_slugs' => [$tackle->slug]]);
    TrainerPokemon::factory()->for($this->bob)->for(Species::factory()->create(['name' => 'Onix']))->create(['position' => 2, 'level' => 25, 'is_shiny' => true, 'move_slugs' => [$tackle->slug]]);

    $this->gus = Trainer::factory()->create(['name' => 'Gus', 'trainer_class' => 'Fisher', 'category' => TrainerCategory::WATER, 'payout' => 1_300]);
    TrainerPokemon::factory()->for($this->gus)->create(['level' => 15, 'move_slugs' => [$tackle->slug]]);
});

it('lists trainers with their payout without errors', function () {
    actingAs($this->user);

    visit(route('trainers.web.index'))
        ->assertNoSmoke()
        ->assertNoAccessibilityIssues()
        ->assertSeeIn('@page-header__title', 'Trainers')
        ->assertSeeIn("@trainer-{$this->bob->id}-row", 'Hiker Bob')
        ->assertSeeIn("@trainer-{$this->bob->id}-row", '2 Pokémon · Lv 20–25')
        ->assertSeeIn("@trainer-{$this->bob->id}-row", 'Has a shiny')
        ->assertSeeIn("@trainer-{$this->bob->id}-row__estimated-payout-indicator", "You'd get about ₽ 1,350 (your team is stronger)")
        ->assertSeeIn("@trainer-{$this->gus->id}-row", 'Fisher Gus')
        ->assertNoJavascriptErrors();
});

it('filters by category tab and by name', function () {
    actingAs($this->user);

    visit(route('trainers.web.index'))
        ->click('@trainers-tabs__water-button')
        ->assertQueryStringHas('category', 'water')
        ->assertPresent("@trainer-{$this->gus->id}-row")
        ->assertMissing("@trainer-{$this->bob->id}-row")
        ->click('@trainers-tabs__all-button')
        ->fill('@trainers-page__search-input', 'bob')
        ->assertPresent("@trainer-{$this->bob->id}-row")
        ->assertMissing("@trainer-{$this->gus->id}-row")
        ->fill('@trainers-page__search-input', 'hiker')
        ->assertSeeIn('@trainers-empty-state', 'No trainers match your search')
        ->assertNoJavascriptErrors();
});

it('shows the trainer team and battles from it', function () {
    actingAs($this->user);

    visit(route('trainers.web.index'))
        ->click("@trainer-{$this->bob->id}-team-dialog__open-button")
        ->assertSeeIn("@trainer-{$this->bob->id}-team-dialog", "Hiker Bob's team")
        ->assertSeeIn("@trainer-{$this->bob->id}-team-dialog", 'Geodude')
        ->assertSeeIn("@trainer-{$this->bob->id}-team-dialog", 'Shiny Onix')
        ->click("@trainer-{$this->bob->id}-team-dialog__challenge-button")
        ->wait(1)
        ->assertPathIs('/battle')
        ->assertSee('Hiker Bob wants to battle!')
        ->assertNoJavascriptErrors();
});

it('disables battling while a battle is in progress', function () {
    Battle::factory()->for($this->user)->create(['status' => BattleStatus::ONGOING]);

    actingAs($this->user);

    visit(route('trainers.web.index'))
        ->assertSeeIn('@battle-in-progress-notice', "You're in a battle.")
        ->assertAttribute("@trainer-{$this->bob->id}-row__challenge-button", 'disabled', '')
        ->assertNoJavascriptErrors();
});
