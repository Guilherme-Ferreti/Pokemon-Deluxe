<?php

declare(strict_types=1);

use App\Trainers\Actions\ContinueEliteFourRunAction;
use Shared\Enums\BattleStatus;
use Shared\Enums\EliteFourRunStatus;
use Shared\Enums\Region;
use Shared\Models\EliteFourRun;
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

    Pokemon::factory()->for($this->user)->inParty()->withActiveMoves()->for(Species::factory()->create(['name' => 'Pikachu']))->regular()->create(['party_position' => 1, 'level' => 70]);

    $tackle = Move::factory()->create();

    TrainerVictory::factory()->for($this->user)->for(Trainer::factory()->gymLeader(Region::KANTO)->create(['name' => 'Brock']))->create();

    foreach (['Lorelei', 'Bruno', 'Agatha', 'Lance'] as $index => $name) {
        TrainerPokemon::factory()->for(Trainer::factory()->eliteFourMember(Region::KANTO, position: $index + 1)->create(['name' => $name]))->create(['move_slugs' => [$tackle->slug]]);
    }

    TrainerPokemon::factory()->for(Trainer::factory()->champion(Region::KANTO)->create(['name' => 'Blue']))->create(['move_slugs' => [$tackle->slug]]);
});

it('starts the Elite Four from the Gyms page', function () {
    actingAs($this->user);

    visit(route('trainers.web.gyms.index'))
        ->assertNoSmoke()
        ->assertSeeIn('@elite-four-card--unlocked', 'Kanto Elite Four')
        ->assertSeeIn('@elite-four-card--unlocked', 'Lorelei')
        ->click('@elite-four-card__start-button')
        ->wait(1)
        ->assertPathIs('/battle')
        ->assertSee('Elite Four Lorelei wants to battle!')
        ->assertNoJavascriptErrors();
});

it('continues and quits a run from the Gyms page', function () {
    EliteFourRun::factory()->for($this->user)->atStage(3)->create();

    actingAs($this->user);

    visit(route('trainers.web.gyms.index'))
        ->assertPresent('@elite-four-card__step-2-item--beaten')
        ->assertPresent('@elite-four-card__step-3-item--next')
        ->assertSeeIn('@elite-four-card__continue-button', 'Continue: battle Agatha')
        ->click('@elite-four-card__quit-button')
        ->assertSeeIn('@elite-four-card__quit-dialog', 'Quit the Kanto Elite Four?')
        ->assertSeeIn('@elite-four-card__quit-dialog', 'Next time you start again from Lorelei.')
        ->click('@elite-four-card__quit-dialog__quit-button')
        ->wait(1)
        ->assertSee('Your Kanto Elite Four run is over. Next time you start again from Lorelei.')
        ->assertPresent('@elite-four-card__start-button')
        ->assertNoJavascriptErrors();

    expect(EliteFourRun::query()->sole()->status)->toBe(EliteFourRunStatus::QUIT);
});

it('goes on to the next member or quits from the battle end screen', function () {
    $run    = EliteFourRun::factory()->for($this->user)->atStage(2)->create();
    $battle = new ContinueEliteFourRunAction()->handle($run);
    $battle->update(['status' => BattleStatus::WON]);
    $run->update(['stage' => 3]);

    actingAs($this->user);

    visit(route('battle.web.show'))
        ->assertSeeIn('@battle-result-card__title', 'You beat Elite Four Bruno!')
        ->assertSeeIn('@battle-result-card', '2 of 5 beaten. Your party is healed before the next battle.')
        ->assertSeeIn('@battle-result-card__next-elite-four-button', 'Next: Agatha')
        ->click('@battle-result-card__quit-elite-four-button')
        ->assertSeeIn('@battle-result-card__quit-elite-four-dialog', 'Quit the Kanto Elite Four?')
        ->click('@battle-result-card__quit-elite-four-dialog__quit-button')
        ->wait(1)
        ->assertPathIs('/gyms')
        ->assertNoJavascriptErrors();

    expect($run->fresh()?->status)->toBe(EliteFourRunStatus::QUIT);
});

it('shows the Champion prize on the end screen', function () {
    $run    = EliteFourRun::factory()->for($this->user)->atStage(5)->create();
    $battle = new ContinueEliteFourRunAction()->handle($run);
    $battle->update(['status' => BattleStatus::WON]);
    $run->update(['status' => EliteFourRunStatus::WON, 'champion_prize' => 30_000]);

    actingAs($this->user);

    visit(route('battle.web.show'))
        ->assertSeeIn('@battle-result-card__title', "You're the Kanto Champion!")
        ->assertSeeIn('@battle-result-card__title-badge-indicator', 'Kanto Champion ✓')
        ->assertSeeIn('@battle-result-rewards__champion-prize-indicator', '+ ₽ 30,000')
        ->assertPresent('@battle-result-card__back-to-gyms-link')
        ->assertNoJavascriptErrors();
});
