<?php

declare(strict_types=1);

use App\Trainers\Actions\QuitEliteFourRunAction;
use App\Trainers\Exceptions\EliteFourBattleOngoingException;
use App\Trainers\Exceptions\EliteFourRunNotActiveException;
use Shared\Enums\BattleStatus;
use Shared\Enums\BattleType;
use Shared\Enums\EliteFourRunStatus;
use Shared\Models\Battle;
use Shared\Models\EliteFourRun;
use Shared\Models\User;

it('quits an active run between battles', function () {
    $user   = User::factory()->create();
    $battle = Battle::factory()->for($user)->create(['type' => BattleType::ELITE_FOUR, 'status' => BattleStatus::WON]);
    $run    = EliteFourRun::factory()->for($user)->atStage(3)->create(['battle_id' => $battle->id]);

    new QuitEliteFourRunAction()->handle($run);

    expect($run->fresh()?->status)->toBe(EliteFourRunStatus::QUIT);
});

it('refuses while the run\'s battle is ongoing', function () {
    $user   = User::factory()->create();
    $battle = Battle::factory()->for($user)->create(['type' => BattleType::ELITE_FOUR, 'status' => BattleStatus::ONGOING]);
    $run    = EliteFourRun::factory()->for($user)->create(['battle_id' => $battle->id]);

    try {
        new QuitEliteFourRunAction()->handle($run);
    } finally {
        expect($run->fresh()?->status)->toBe(EliteFourRunStatus::ACTIVE);
    }
})->throws(EliteFourBattleOngoingException::class);

it('refuses a run that has ended', function () {
    $run = EliteFourRun::factory()->ended(EliteFourRunStatus::WON)->create();

    new QuitEliteFourRunAction()->handle($run);
})->throws(EliteFourRunNotActiveException::class);
