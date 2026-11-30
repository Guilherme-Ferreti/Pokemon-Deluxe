<?php

declare(strict_types=1);

use App\Battle\Events\BattleEnded;
use App\Pokemon\Mechanics\StatsCalculator;
use App\Trainers\Events\BadgeEarned;
use App\Trainers\Listeners\PayOutOnBattleEnded;
use Illuminate\Support\Facades\Event;
use Shared\Enums\BattleLogKind;
use Shared\Enums\BattleStatus;
use Shared\Enums\BattleType;
use Shared\Enums\PokemonGender;
use Shared\Enums\PokemonType;
use Shared\Enums\Region;
use Shared\Enums\TrainerRole;
use Shared\Models\Battle;
use Shared\Models\Trainer;
use Shared\Models\TrainerVictory;
use Shared\Models\User;
use Shared\ValueObjects\BattleLogEntry;
use Shared\ValueObjects\BattleSide;
use Shared\ValueObjects\BattleState;
use Shared\ValueObjects\Combatant;

use function Pest\Laravel\assertDatabaseCount;

beforeEach(function () {
    $this->combatant = function (int $level, bool $hasEnteredField, ?string $pokemonId = null): Combatant {
        $maxHp = new StatsCalculator()->calculate($level, boost: 0, isShiny: false)->hp;

        return new Combatant(
            pokemonId: $pokemonId,
            speciesId: 'species-id',
            level: $level,
            boost: 0,
            isShiny: false,
            gender: PokemonGender::MALE,
            types: [PokemonType::NORMAL],
            moveIds: ['move-id'],
            maxHp: $maxHp,
            currentHp: $pokemonId === null ? 0 : $maxHp,
            ailment: null,
            ailmentTurnsLeft: 0,
            confusionTurnsLeft: 0,
            hasEnteredField: $hasEnteredField,
            usedOncePerBattleMoveIds: [],
        );
    };

    $this->endedBattle = function (User $user, Trainer $trainer, BattleType $type, BattleStatus $status, BattleSide $playerSide, BattleSide $opponentSide): BattleEnded {
        $battle = Battle::factory()->for($user)->create([
            'type'   => $type,
            'status' => $status,
            'state'  => new BattleState(
                turn: 4,
                playerSide: $playerSide,
                opponentSide: $opponentSide,
                isAwaitingSendOut: false,
                log: [],
                trainerId: $trainer->id,
                trainerName: "{$trainer->trainer_class} {$trainer->name}",
                trainerPayout: $trainer->payout,
            ),
        ]);

        return new BattleEnded($battle->id, $user->id, $type, $status, isWin: $status === BattleStatus::WON, trainerId: $trainer->id);
    };
});

it('pays the formula for the player pokemon that entered the field and says so in the log', function () {
    $user    = User::factory()->withMoney(0)->create();
    $trainer = Trainer::factory()->create(['payout' => 1_800]);

    $event = ($this->endedBattle)($user, $trainer, BattleType::TRAINER, BattleStatus::WON, new BattleSide([
        ($this->combatant)(30, hasEnteredField: true, pokemonId: 'pokemon-1'),
        ($this->combatant)(20, hasEnteredField: true, pokemonId: 'pokemon-2'),
        ($this->combatant)(100, hasEnteredField: false, pokemonId: 'pokemon-3'),
    ], 0), new BattleSide([
        ($this->combatant)(20, hasEnteredField: true),
        ($this->combatant)(25, hasEnteredField: true),
    ], 0));

    new PayOutOnBattleEnded()->handle($event);

    expect($user->fresh()?->money)->toBe(1_620)
        ->and(Battle::query()->findOrFail($event->battleId)->state->log)->toEqual([
            new BattleLogEntry(4, BattleLogKind::RESULT, 'You got ₽ 1,620 for winning!'),
        ]);
});

it('pays in full when the player is not above the trainer, and less to a higher-level team', function (int $playerLevel, int $expectedMoney) {
    $user    = User::factory()->withMoney(0)->create();
    $trainer = Trainer::factory()->create(['payout' => 10_000]);

    new PayOutOnBattleEnded()->handle(($this->endedBattle)($user, $trainer, BattleType::TRAINER, BattleStatus::WON, new BattleSide([
        ($this->combatant)($playerLevel, hasEnteredField: true, pokemonId: 'pokemon-1'),
    ], 0), new BattleSide([
        ($this->combatant)(40, hasEnteredField: true),
    ], 0)));

    expect($user->fresh()?->money)->toBe($expectedMoney);
})->with([
    'lower level' => [30, 10_000],
    'Lv 50'       => [50, 8_000],
    'Lv 100'      => [100, 4_000],
]);

it('counts each victory and keeps the first win date', function () {
    $user    = User::factory()->withMoney(0)->create();
    $trainer = Trainer::factory()->create();
    $victory = TrainerVictory::factory()->for($user)->for($trainer)->create(['wins' => 2, 'first_won_at' => '2026-11-01 10:00:00']);

    new PayOutOnBattleEnded()->handle(($this->endedBattle)($user, $trainer, BattleType::TRAINER, BattleStatus::WON, new BattleSide([
        ($this->combatant)(30, hasEnteredField: true, pokemonId: 'pokemon-1'),
    ], 0), new BattleSide([
        ($this->combatant)(30, hasEnteredField: true),
    ], 0)));

    $otherTrainer = Trainer::factory()->create();

    new PayOutOnBattleEnded()->handle(($this->endedBattle)($user, $otherTrainer, BattleType::GYM, BattleStatus::WON, new BattleSide([
        ($this->combatant)(30, hasEnteredField: true, pokemonId: 'pokemon-1'),
    ], 0), new BattleSide([
        ($this->combatant)(30, hasEnteredField: true),
    ], 0)));

    expect($victory->fresh()?->wins)->toBe(3)
        ->and($victory->fresh()?->first_won_at->toDateTimeString())->toBe('2026-11-01 10:00:00')
        ->and(TrainerVictory::query()->whereBelongsTo($otherTrainer)->sole()->wins)->toBe(1);
});

it('pays a trainer met while exploring from the battle payout and records no victory', function () {
    $user   = User::factory()->withMoney(0)->create();
    $battle = Battle::factory()->for($user)->create([
        'type'   => BattleType::TRAINER,
        'status' => BattleStatus::WON,
        'state'  => new BattleState(
            turn: 3,
            playerSide: new BattleSide([($this->combatant)(13, hasEnteredField: true, pokemonId: 'pokemon-1')], 0),
            opponentSide: new BattleSide([($this->combatant)(4, hasEnteredField: true), ($this->combatant)(9, hasEnteredField: true)], 0),
            isAwaitingSendOut: false,
            log: [],
            trainerName: 'Bug Catcher Sam',
            trainerPayout: 650,
        ),
    ]);

    new PayOutOnBattleEnded()->handle(new BattleEnded($battle->id, $user->id, BattleType::TRAINER, BattleStatus::WON, isWin: true, trainerId: null));

    assertDatabaseCount(TrainerVictory::class, 0);

    expect($user->fresh()?->money)->toBe(325);
});

it('pays nothing and records nothing for a loss, a run or an Elite Four battle', function (BattleType $type, BattleStatus $status) {
    $user    = User::factory()->withMoney(0)->create();
    $trainer = Trainer::factory()->create(['role' => TrainerRole::ELITE_FOUR, 'payout' => 0]);

    $event = ($this->endedBattle)($user, $trainer, $type, $status, new BattleSide([
        ($this->combatant)(30, hasEnteredField: true, pokemonId: 'pokemon-1'),
    ], 0), new BattleSide([
        ($this->combatant)(30, hasEnteredField: true),
    ], 0));

    new PayOutOnBattleEnded()->handle($event);

    assertDatabaseCount(TrainerVictory::class, 0);

    expect($user->fresh()?->money)->toBe(0)
        ->and(Battle::query()->findOrFail($event->battleId)->state->log)->toBeEmpty();
})->with([
    'loss'       => [BattleType::TRAINER, BattleStatus::LOST],
    'run'        => [BattleType::TRAINER, BattleStatus::FORFEITED],
    'elite four' => [BattleType::ELITE_FOUR, BattleStatus::WON],
]);

it('gives the badge on the first gym win and counts the region badges', function () {
    Event::fake([BadgeEarned::class]);

    $user         = User::factory()->withMoney(0)->create();
    $beatenLeader = Trainer::factory()->gymLeader(Region::JOHTO, position: 1)->create();
    $leader       = Trainer::factory()->gymLeader(Region::JOHTO, position: 2)->create(['payout' => 3_000]);
    $otherRegion  = Trainer::factory()->gymLeader(Region::KANTO, position: 1)->create();
    TrainerVictory::factory()->for($user)->for($beatenLeader)->create();
    TrainerVictory::factory()->for($user)->for($otherRegion)->create();

    new PayOutOnBattleEnded()->handle(($this->endedBattle)($user, $leader, BattleType::GYM, BattleStatus::WON, new BattleSide([
        ($this->combatant)(30, hasEnteredField: true, pokemonId: 'pokemon-1'),
    ], 0), new BattleSide([
        ($this->combatant)(30, hasEnteredField: true),
    ], 0)));

    assertDatabaseCount(TrainerVictory::class, 3);

    expect($user->fresh()?->money)->toBe(3_000);

    Event::assertDispatchedTimes(BadgeEarned::class, 1);
    Event::assertDispatched(BadgeEarned::class, fn (BadgeEarned $event) => $event->userId === $user->id
        && $event->leaderId === $leader->id
        && $event->region === Region::JOHTO
        && $event->regionBadgeCount === 2);
});

it('pays a gym rematch without a new badge', function () {
    Event::fake([BadgeEarned::class]);

    $user   = User::factory()->withMoney(0)->create();
    $leader = Trainer::factory()->gymLeader()->create(['payout' => 2_000]);
    TrainerVictory::factory()->for($user)->for($leader)->create(['wins' => 1]);

    new PayOutOnBattleEnded()->handle(($this->endedBattle)($user, $leader, BattleType::GYM, BattleStatus::WON, new BattleSide([
        ($this->combatant)(30, hasEnteredField: true, pokemonId: 'pokemon-1'),
    ], 0), new BattleSide([
        ($this->combatant)(30, hasEnteredField: true),
    ], 0)));

    assertDatabaseCount(TrainerVictory::class, 1);

    expect($user->fresh()?->money)->toBe(2_000);

    Event::assertNotDispatched(BadgeEarned::class);
});
