<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;
use Shared\Enums\ListingStatus;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\TradeListing;
use Shared\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

beforeEach(function () {
    $this->user = User::factory()->create(['money' => 800]);
    Pokemon::factory()->for($this->user)->inParty()->create(['party_position' => 1]);
    $this->pokemon = Pokemon::factory()->for($this->user)->for(Species::factory()->create(['name' => 'Gible']))->regular()->inBox()->create();
});

it('redirects guests to login', function () {
    post(route('trading.web.listings.store'), ['pokemonId' => $this->pokemon->id])
        ->assertRedirectToRoute('auth.web.login.create');
});

it('lists the pokemon for the fee', function () {
    actingAs($this->user)
        ->post(route('trading.web.listings.store'), ['pokemonId' => $this->pokemon->id, 'lookingFor' => ' Shiny Dragon types '])
        ->assertRedirect(route('trading.web.index'))
        ->assertInertiaFlash('toast.type', 'success')
        ->assertInertiaFlash('toast.message', 'Gible is on the trade market.');

    $listing = TradeListing::query()->sole();

    expect($listing->pokemon_id)->toBe($this->pokemon->id)
        ->and($listing->looking_for)->toBe('Shiny Dragon types')
        ->and($listing->status)->toBe(ListingStatus::OPEN)
        ->and($this->pokemon->fresh()->is_on_trade_hold)->toBeTrue()
        ->and($this->user->fresh()->money)->toBe(300);
});

it("gives 404 for another player's pokemon", function () {
    actingAs($this->user)
        ->post(route('trading.web.listings.store'), ['pokemonId' => Pokemon::factory()->create()->id])
        ->assertNotFound();
});

it('validates the input', function (array $input, string $field) {
    actingAs($this->user)
        ->post(route('trading.web.listings.store'), $input)
        ->assertSessionHasErrors($field);

    expect(TradeListing::query()->count())->toBe(0);
})->with([
    'missing pokemon'      => [[], 'pokemonId'],
    'too long looking for' => [fn () => ['pokemonId' => $this->pokemon->id, 'lookingFor' => str_repeat('a', 201)], 'lookingFor'],
]);

it('warns when the pokemon cannot be listed', function (Closure $prepare, string $message) {
    $prepare($this);

    actingAs($this->user)
        ->from(route('trading.web.index'))
        ->post(route('trading.web.listings.store'), ['pokemonId' => $this->pokemon->id])
        ->assertRedirect(route('trading.web.index'))
        ->assertInertiaFlash('toast.type', 'warning')
        ->assertInertiaFlash('toast.message', $message);

    expect(TradeListing::query()->count())->toBe(0);
})->with([
    'locked'           => [fn ($test) => $test->pokemon->update(['is_locked' => true]), "Gible can't be traded. It is locked. Unlock it first."],
    'not enough money' => [fn ($test) => $test->user->forceFill(['money' => 499])->save(), 'You need ₽ 500 but only have ₽ 499.'],
]);

it('lists the pokemon a player can choose from with the reason the others cannot be listed', function () {
    $this->pokemon->update(['level' => 30]);
    $locked = Pokemon::factory()->for($this->user)->inBox()->locked()->create(['level' => 50]);
    $onHold = Pokemon::factory()->for($this->user)->onTradeHold()->create(['level' => 40]);
    $leader = $this->user->pokemon()->inParty()->sole();

    actingAs($this->user)
        ->get(route('trading.web.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('listablePokemon')
            ->where('listingRules', ['fee' => 500, 'days' => 7, 'lookingForMaxLength' => 200])
            ->reloadOnly('listablePokemon', fn (Assert $reload) => $reload
                ->has('listablePokemon', 4)
                ->where('listablePokemon.0.id', $leader->id)
                ->where('listablePokemon.0.untradeableReason', 'Last in party')
                ->where('listablePokemon.1.id', $locked->id)
                ->where('listablePokemon.1.untradeableReason', 'Locked')
                ->where('listablePokemon.2.id', $onHold->id)
                ->where('listablePokemon.2.untradeableReason', 'In a trade')
                ->where('listablePokemon.3.id', $this->pokemon->id)
                ->where('listablePokemon.3.untradeableReason', null)));
});

it('searches the pokemon a player can choose from', function () {
    Pokemon::factory()->for($this->user)->for(Species::factory()->create(['name' => 'Rattata']))->inBox()->create();

    actingAs($this->user)
        ->get(route('trading.web.index', ['listableSearch' => 'gib']))
        ->assertInertia(fn (Assert $page) => $page
            ->reloadOnly('listablePokemon', fn (Assert $reload) => $reload
                ->has('listablePokemon', 1)
                ->where('listablePokemon.0.id', $this->pokemon->id)
                ->where('listablePokemon.0.name', 'Gible')));
});
