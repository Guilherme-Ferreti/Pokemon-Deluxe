<?php

declare(strict_types=1);

use App\Trading\Actions\CreateListingAction;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Shared\Enums\Region;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\Trainer;
use Shared\Models\TrainerVictory;
use Shared\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\travelTo;

it('redirects guests to login', function () {
    get(route('social.web.players.show', User::factory()->create()))->assertRedirectToRoute('auth.web.login.create');
});

it('gives 404 for an unknown player', function () {
    actingAs(User::factory()->create())
        ->get(route('social.web.players.show', ['user' => 'unknown']))
        ->assertNotFound();
});

it("shows another player's profile", function () {
    Notification::fake();
    travelTo('2026-03-10 09:00:00');
    $misty = User::factory()->create(['name' => 'Misty', 'money' => 500, 'best_tower_floor' => 137]);
    travelTo('2026-11-30 09:00:00');

    $species = Species::factory()->count(3)->create();
    Pokemon::factory()->for($misty)->for($species[0])->inParty()->shiny()->create(['party_position' => 1]);
    $listed  = Pokemon::factory()->for($misty)->for($species[1])->regular()->inBox()->create();
    $listing = new CreateListingAction()->handle($misty, $listed, null);
    $boulder = Trainer::factory()->gymLeader(Region::KANTO, 1)->create(['badge_name' => 'Boulder Badge']);
    TrainerVictory::factory()->for($misty)->for($boulder)->create();

    actingAs(User::factory()->create())
        ->get(route('social.web.players.show', $misty))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Social/pages/Players/Show/index')
            ->where('player.id', $misty->id)
            ->where('player.name', 'Misty')
            ->where('player.joinedOn', 'Mar 2026')
            ->where('player.isJoinedToday', false)
            ->where('player.isOwnProfile', false)
            ->where('player.pokedexCount', 2)
            ->where('player.speciesCount', Species::query()->count())
            ->where('player.shinyCount', 1)
            ->where('player.bestTowerFloor', 137)
            ->where('player.regions.0.region', Region::KANTO->value)
            ->where('player.regions.0.badges', [['name' => 'Boulder Badge', 'isEarned' => true]])
            ->has('player.listings', 1)
            ->where('player.listings.0.id', $listing->id)
            ->where('player.listings.0.sellerId', $misty->id)
            ->missing('player.email')
            ->missing('player.money'));
});

it('marks the own profile and a player who joined today', function () {
    $player = User::factory()->create();

    actingAs($player)
        ->get(route('social.web.players.show', $player))
        ->assertInertia(fn (Assert $page) => $page
            ->where('player.isOwnProfile', true)
            ->where('player.isJoinedToday', true)
            ->where('player.listings', []));
});
