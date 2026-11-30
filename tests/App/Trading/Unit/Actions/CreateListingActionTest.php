<?php

declare(strict_types=1);

use App\Economy\Exceptions\NotEnoughMoneyException;
use App\Pokemon\Exceptions\PartyCannotBeEmptyException;
use App\Trading\Actions\CreateListingAction;
use App\Trading\Exceptions\PokemonNotTradeableException;
use Shared\Enums\ListingStatus;
use Shared\Models\Battle;
use Shared\Models\Pokemon;
use Shared\Models\TowerRun;
use Shared\Models\TradeListing;
use Shared\Models\User;

use function Pest\Laravel\assertDatabaseCount;

beforeEach(function () {
    $this->user = User::factory()->create(['money' => 2_000]);
});

it('lists a box pokemon, spending the fee and putting it on hold', function () {
    $pokemon = Pokemon::factory()->for($this->user)->inBox()->create();

    $listing = new CreateListingAction()->handle($this->user, $pokemon, '  Shiny Dragon types  ');

    expect($listing->fresh())
        ->user_id->toBe($this->user->id)
        ->pokemon_id->toBe($pokemon->id)
        ->looking_for->toBe('Shiny Dragon types')
        ->status->toBe(ListingStatus::OPEN)
        ->fee->toBe(500)
        ->expires_at->toEqual(now()->addDays(7)->startOfSecond())
        ->and($this->user->fresh()->money)->toBe(1_500)
        ->and($pokemon->fresh()->is_on_trade_hold)->toBeTrue();
});

it('stores an empty looking-for text as none', function () {
    $pokemon = Pokemon::factory()->for($this->user)->inBox()->create();

    $listing = new CreateListingAction()->handle($this->user, $pokemon, '   ');

    expect($listing->looking_for)->toBeNull();
});

it('takes a party pokemon out of the party and closes the gap', function () {
    $first  = Pokemon::factory()->for($this->user)->inParty()->create(['party_position' => 1]);
    $listed = Pokemon::factory()->for($this->user)->inParty()->create(['party_position' => 2]);
    $third  = Pokemon::factory()->for($this->user)->inParty()->create(['party_position' => 3]);

    new CreateListingAction()->handle($this->user, $listed, null);

    expect($listed->fresh())
        ->in_party->toBeFalse()
        ->party_position->toBeNull()
        ->is_on_trade_hold->toBeTrue()
        ->and($this->user->pokemon()->inPartyOrder()->pluck('party_position', 'id')->all())->toBe([$first->id => 1, $third->id => 2]);
});

it('refuses a pokemon that cannot be traded and changes nothing', function (Closure $makePokemon, string $message) {
    $pokemon = $makePokemon($this->user);

    expect(fn () => new CreateListingAction()->handle($this->user, $pokemon, null))
        ->toThrow(PokemonNotTradeableException::class, $pokemon->getDisplayName() . " can't be traded. {$message}");

    assertDatabaseCount(TradeListing::class, 0);

    expect($this->user->fresh()->money)->toBe(2_000);
})->with([
    'locked' => [
        fn (User $user) => Pokemon::factory()->for($user)->inBox()->locked()->create(),
        'It is locked. Unlock it first.',
    ],
    'on trade hold' => [
        fn (User $user) => Pokemon::factory()->for($user)->onTradeHold()->create(),
        'It is already in a listing or an offer.',
    ],
    'in an ongoing battle' => [
        function (User $user) {
            $pokemon = Pokemon::factory()->for($user)->inBox()->create();
            Battle::factory()->for($user)->withPlayerPokemonIds([$pokemon->id])->create();

            return $pokemon;
        },
        'It is taking part in a battle. Finish the battle first.',
    ],
    'in an active Battle Tower run' => [
        function (User $user) {
            $team = Pokemon::factory()->for($user)->inBox()->count(6)->create();
            TowerRun::factory()->for($user)->withTeam($team)->create();

            return $team[0];
        },
        'It is in a Battle Tower run. Quit the run first.',
    ],
]);

it('lists a pokemon that is not in the ongoing battle or the ended Tower run', function () {
    $pokemon = Pokemon::factory()->for($this->user)->inBox()->create();
    Battle::factory()->for($this->user)->create();
    TowerRun::factory()->for($this->user)->withTeam([$pokemon, ...Pokemon::factory()->for($this->user)->count(5)->create()])->ended()->create();

    new CreateListingAction()->handle($this->user, $pokemon, null);

    expect($pokemon->fresh()->is_on_trade_hold)->toBeTrue();
});

it('refuses the last party pokemon', function () {
    $pokemon = Pokemon::factory()->for($this->user)->inParty()->create(['party_position' => 1]);

    expect(fn () => new CreateListingAction()->handle($this->user, $pokemon, null))->toThrow(PartyCannotBeEmptyException::class)
        ->and($pokemon->fresh())->in_party->toBeTrue()->is_on_trade_hold->toBeFalse()
        ->and($this->user->fresh()->money)->toBe(2_000);

    assertDatabaseCount(TradeListing::class, 0);
});

it('refuses without enough money for the fee', function () {
    $this->user->money = 499;
    $this->user->save();
    $pokemon = Pokemon::factory()->for($this->user)->inParty()->create(['party_position' => 2]);
    Pokemon::factory()->for($this->user)->inParty()->create(['party_position' => 1]);

    expect(fn () => new CreateListingAction()->handle($this->user, $pokemon, null))->toThrow(NotEnoughMoneyException::class)
        ->and($pokemon->fresh())->in_party->toBeTrue()->party_position->toBe(2)->is_on_trade_hold->toBeFalse();

    assertDatabaseCount(TradeListing::class, 0);
});

it("refuses another player's pokemon", function () {
    new CreateListingAction()->handle($this->user, Pokemon::factory()->inBox()->create(), null);
})->throws(InvalidArgumentException::class, 'does not belong to the player');
