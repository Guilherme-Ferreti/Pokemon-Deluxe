<?php

declare(strict_types=1);

use App\Battle\Events\BattleEnded;
use App\Trainers\Events\ChampionDefeated;
use App\Trainers\Listeners\AdvanceEliteFourRunOnBattleEnded;
use Illuminate\Support\Facades\Event;
use Shared\Enums\BattleLogKind;
use Shared\Enums\BattleStatus;
use Shared\Enums\BattleType;
use Shared\Enums\EliteFourRunStatus;
use Shared\Enums\Region;
use Shared\Models\Battle;
use Shared\Models\EliteFourRun;
use Shared\Models\Trainer;
use Shared\Models\TrainerVictory;
use Shared\Models\User;
use Shared\ValueObjects\BattleLogEntry;

use function Pest\Laravel\assertDatabaseCount;

beforeEach(function () {
    Event::fake([ChampionDefeated::class]);
});

it('moves to the next stage after beating a member, without paying', function () {
    $user   = User::factory()->withMoney(0)->create();
    $member = Trainer::factory()->eliteFourMember(position: 2)->create();
    $battle = Battle::factory()->for($user)->create(['type' => BattleType::ELITE_FOUR, 'status' => BattleStatus::WON]);
    $run    = EliteFourRun::factory()->for($user)->atStage(2)->create(['battle_id' => $battle->id]);

    new AdvanceEliteFourRunOnBattleEnded()->handle(new BattleEnded($battle->id, $user->id, BattleType::ELITE_FOUR, BattleStatus::WON, isWin: true, trainerId: $member->id));

    assertDatabaseCount(TrainerVictory::class, 0);

    expect($run->fresh()?->stage)->toBe(3)
        ->and($run->fresh()?->status)->toBe(EliteFourRunStatus::ACTIVE)
        ->and($user->fresh()?->money)->toBe(0);

    Event::assertNotDispatched(ChampionDefeated::class);
});

it('ends the run after a loss or a run from the battle', function (BattleStatus $status) {
    $user   = User::factory()->create();
    $member = Trainer::factory()->eliteFourMember(position: 3)->create();
    $battle = Battle::factory()->for($user)->create(['type' => BattleType::ELITE_FOUR, 'status' => $status]);
    $run    = EliteFourRun::factory()->for($user)->atStage(3)->create(['battle_id' => $battle->id]);

    new AdvanceEliteFourRunOnBattleEnded()->handle(new BattleEnded($battle->id, $user->id, BattleType::ELITE_FOUR, $status, isWin: false, trainerId: $member->id));

    expect($run->fresh()?->status)->toBe(EliteFourRunStatus::LOST)
        ->and($run->fresh()?->stage)->toBe(3);
})->with([
    'loss' => [BattleStatus::LOST],
    'run'  => [BattleStatus::FORFEITED],
]);

it('crowns the champion, records the win and pays the prize the first time', function () {
    $user     = User::factory()->withMoney(100)->create();
    $champion = Trainer::factory()->champion(Region::JOHTO)->create();
    $battle   = Battle::factory()->for($user)->create(['type' => BattleType::ELITE_FOUR, 'status' => BattleStatus::WON]);
    $run      = EliteFourRun::factory()->for($user)->atStage(5)->create(['region' => Region::JOHTO, 'battle_id' => $battle->id]);

    new AdvanceEliteFourRunOnBattleEnded()->handle(new BattleEnded($battle->id, $user->id, BattleType::ELITE_FOUR, BattleStatus::WON, isWin: true, trainerId: $champion->id));

    assertDatabaseCount(TrainerVictory::class, 1);

    expect($run->fresh()?->status)->toBe(EliteFourRunStatus::WON)
        ->and($run->fresh()?->champion_prize)->toBe(30_000)
        ->and($user->fresh()?->money)->toBe(30_100)
        ->and(TrainerVictory::query()->sole()->trainer_id)->toBe($champion->id)
        ->and($battle->fresh()?->state->log)->toContainEqual(new BattleLogEntry(1, BattleLogKind::RESULT, "You're the Johto Champion! You got ₽ 30,000."));

    Event::assertDispatched(ChampionDefeated::class, fn (ChampionDefeated $event) => $event->userId === $user->id
        && $event->championId === $champion->id
        && $event->region === Region::JOHTO
        && $event->isFirstWin);
});

it('pays no prize for beating the champion again', function () {
    $user     = User::factory()->withMoney(0)->create();
    $champion = Trainer::factory()->champion()->create();
    TrainerVictory::factory()->for($user)->for($champion)->create(['wins' => 1]);
    $battle = Battle::factory()->for($user)->create(['type' => BattleType::ELITE_FOUR, 'status' => BattleStatus::WON]);
    $run    = EliteFourRun::factory()->for($user)->atStage(5)->create(['battle_id' => $battle->id]);

    new AdvanceEliteFourRunOnBattleEnded()->handle(new BattleEnded($battle->id, $user->id, BattleType::ELITE_FOUR, BattleStatus::WON, isWin: true, trainerId: $champion->id));

    expect($run->fresh()?->status)->toBe(EliteFourRunStatus::WON)
        ->and($run->fresh()?->champion_prize)->toBe(0)
        ->and($user->fresh()?->money)->toBe(0)
        ->and(TrainerVictory::query()->sole()->wins)->toBe(2)
        ->and($battle->fresh()?->state->log)->toBeEmpty();

    Event::assertDispatched(ChampionDefeated::class, fn (ChampionDefeated $event) => ! $event->isFirstWin);
});

it('ignores a battle that belongs to no run', function () {
    $user   = User::factory()->create();
    $battle = Battle::factory()->for($user)->create(['type' => BattleType::ELITE_FOUR, 'status' => BattleStatus::WON]);
    $run    = EliteFourRun::factory()->for($user)->atStage(2)->create();

    new AdvanceEliteFourRunOnBattleEnded()->handle(new BattleEnded($battle->id, $user->id, BattleType::ELITE_FOUR, BattleStatus::WON, isWin: true));

    expect($run->fresh()?->stage)->toBe(2);
});
