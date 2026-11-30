<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Shared\Enums\BattleStatus;
use Shared\Enums\PokemonType;
use Shared\Enums\TrainerCategory;
use Shared\Models\Battle;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\Trainer;
use Shared\Models\TrainerPokemon;
use Shared\Models\User;
use Shared\ValueObjects\SpeciesPortraits;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('redirects guests to login', function () {
    get(route('trainers.web.index'))->assertRedirectToRoute('auth.web.login.create');
});

it('lists trainers sorted by level with their team and payout', function () {
    $user = User::factory()->create();
    Pokemon::factory()->for($user)->inParty()->create(['party_position' => 1, 'level' => 20]);

    $geodude = Species::factory()->create(['name' => 'Geodude', 'types' => [PokemonType::ROCK, PokemonType::GROUND], 'portraits' => new SpeciesPortraits(regular: 'https://example.com/geodude.png', shiny: 'https://example.com/geodude-shiny.png')]);
    $onix    = Species::factory()->create(['name' => 'Onix', 'types' => [PokemonType::ROCK, PokemonType::GROUND]]);
    $machop  = Species::factory()->create(['name' => 'Machop', 'types' => [PokemonType::FIGHTING]]);

    $liz = Trainer::factory()->create(['name' => 'Liz', 'trainer_class' => 'Ace Trainer', 'category' => TrainerCategory::EXPERTS, 'payout' => 12_000]);
    TrainerPokemon::factory()->for($liz)->for($machop)->create(['position' => 1, 'level' => 80]);

    $bob         = Trainer::factory()->create(['name' => 'Bob', 'trainer_class' => 'Hiker', 'category' => TrainerCategory::OUTDOORS, 'payout' => 1_800]);
    $bobsGeodude = TrainerPokemon::factory()->for($bob)->for($geodude)->create(['position' => 1, 'level' => 10, 'is_shiny' => true]);
    TrainerPokemon::factory()->for($bob)->for($machop)->create(['position' => 2, 'level' => 12]);
    TrainerPokemon::factory()->for($bob)->for($onix)->create(['position' => 3, 'level' => 14]);

    Trainer::factory()->gymLeader()->has(TrainerPokemon::factory(), 'team')->create();

    actingAs($user);

    get(route('trainers.web.index'))
        ->assertSuccessful()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Trainers/pages/Trainers/Index/index')
            ->where('isBattleInProgress', false)
            ->has('trainers', 2)
            ->where('trainers.1.id', $liz->id)
            ->where('trainers.1.estimatedPayout', 12_000)
            ->where('trainers.0.id', $bob->id)
            ->where('trainers.0.name', 'Bob')
            ->where('trainers.0.trainerClass', 'Hiker')
            ->where('trainers.0.fullName', 'Hiker Bob')
            ->where('trainers.0.sprite', null)
            ->where('trainers.0.category', 'outdoors')
            ->where('trainers.0.teamSize', 3)
            ->where('trainers.0.lowestLevel', 10)
            ->where('trainers.0.highestLevel', 14)
            ->where('trainers.0.types', ['rock', 'ground', 'fighting'])
            ->where('trainers.0.hasShiny', true)
            ->where('trainers.0.payout', 1_800)
            ->where('trainers.0.estimatedPayout', 1_080)
            ->where('trainers.0.team.0', ['id' => $bobsGeodude->id, 'name' => 'Shiny Geodude', 'portrait' => 'https://example.com/geodude-shiny.png', 'level' => 10, 'types' => ['rock', 'ground'], 'isShiny' => true])
            ->where('trainers.0.team.1.name', 'Machop')
            ->where('trainers.0.team.2.name', 'Onix')
        );
});

it('says when a battle is in progress', function () {
    $user = User::factory()->create();
    Battle::factory()->for($user)->create(['status' => BattleStatus::ONGOING]);

    actingAs($user);

    get(route('trainers.web.index'))
        ->assertInertia(fn (Assert $page) => $page->where('isBattleInProgress', true));
});
