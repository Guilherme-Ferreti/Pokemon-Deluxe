<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\travel;
use function Pest\Laravel\travelTo;

it('redirects guests to login', function () {
    get(route('social.web.players.index'))->assertRedirectToRoute('auth.web.login.create');
});

it('lists the newest players first without a search', function () {
    travelTo('2026-03-10 09:00:00');
    $misty = User::factory()->create(['name' => 'Misty']);
    travel(1)->days();
    $brock = User::factory()->create(['name' => 'Brock']);
    travelTo('2026-11-30 09:00:00');
    $dawn = User::factory()->create(['name' => 'Dawn']);

    actingAs($dawn)
        ->get(route('social.web.players.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Social/pages/Players/Index/index')
            ->where('search', null)
            ->has('players.data', 3)
            ->where('players.data.0.id', $dawn->id)
            ->where('players.data.1.id', $brock->id)
            ->where('players.data.2.id', $misty->id)
            ->where('players.data.2', [
                'id'                => $misty->id,
                'name'              => 'Misty',
                'joinedOn'          => 'Mar 2026',
                'isJoinedToday'     => false,
                'pokedexPercentage' => 0,
            ])
            ->where('players.data.0.isJoinedToday', true));
});

it('finds players by any part of the name ignoring case, sorted by name', function () {
    $ashley = User::factory()->create(['name' => 'Ashley']);
    $ash    = User::factory()->create(['name' => 'ASH']);
    $dash   = User::factory()->create(['name' => 'Dash_99']);
    User::factory()->create(['name' => 'Misty']);

    actingAs($ash)
        ->get(route('social.web.players.index', ['search' => ' aSh ']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('search', 'aSh')
            ->where('players.total', 3)
            ->has('players.data', 3)
            ->where('players.data.0.id', $ash->id)
            ->where('players.data.1.id', $ashley->id)
            ->where('players.data.2.id', $dash->id));
});

it('treats underscores and percent signs in a search as plain characters', function () {
    $dash = User::factory()->create(['name' => 'Dash_99']);
    User::factory()->create(['name' => 'Dash199']);

    actingAs($dash)
        ->get(route('social.web.players.index', ['search' => 'h_9']))
        ->assertInertia(fn (Assert $page) => $page->has('players.data', 1)
            ->where('players.data.0.id', $dash->id));

    actingAs($dash)
        ->get(route('social.web.players.index', ['search' => '%']))
        ->assertInertia(fn (Assert $page) => $page->where('players.total', 0));
});

it('shows the share of every species each player has caught', function () {
    $species = Species::factory()->count(4)->create();
    $misty   = User::factory()->create();
    Pokemon::factory()->for($misty)->for($species[0])->create();
    Pokemon::factory()->for($misty)->for($species[0])->create();
    Pokemon::factory()->for($misty)->for($species[1])->create();

    actingAs($misty)
        ->get(route('social.web.players.index', ['search' => $misty->name]))
        ->assertInertia(fn (Assert $page) => $page->where('players.data.0.pokedexPercentage', (int) round(2 / Species::query()->count() * 100)));
});

it('lists 20 players per page', function () {
    $players = User::factory()->count(21)->create();

    actingAs($players[0])
        ->get(route('social.web.players.index', ['page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('players.total', 21)
            ->where('players.currentPage', 2)
            ->has('players.data', 1));
});
