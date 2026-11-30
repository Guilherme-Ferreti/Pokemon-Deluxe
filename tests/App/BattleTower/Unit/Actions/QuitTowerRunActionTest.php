<?php

declare(strict_types=1);

use App\BattleTower\Actions\QuitTowerRunAction;
use App\BattleTower\Exceptions\TowerBattleOngoingException;
use App\BattleTower\Exceptions\TowerRunNotActiveException;
use Shared\Enums\BattleStatus;
use Shared\Enums\BattleType;
use Shared\Enums\TowerRunStatus;
use Shared\Models\Battle;
use Shared\Models\Pokemon;
use Shared\Models\TowerRun;
use Shared\Models\User;
use Shared\ValueObjects\TowerTeamMember;

it('ends the run between floors, paying the saved XP and keeping points and best floor', function () {
    $user    = User::factory()->create(['best_tower_floor' => 3, 'battle_points' => 10]);
    $pokemon = Pokemon::factory()->for($user)->withActiveMoves()->count(6)->create(['level' => 40, 'experience' => 0]);
    $run     = TowerRun::factory()->for($user)->withTeam($pokemon)->atFloor(12)->create(['battle_points_earned' => 17]);
    $run->update(['team' => $run->team->mapMembers(fn (TowerTeamMember $member) => $member->withExperienceSaved(250))]);

    new QuitTowerRunAction()->handle($run);

    expect($run->fresh()?->status)->toBe(TowerRunStatus::ENDED)
        ->and($pokemon->map(fn (Pokemon $member) => $member->fresh()?->experience)->all())->toBe(array_fill(0, 6, 250))
        ->and($user->fresh()?->battle_points)->toBe(27)
        ->and($user->fresh()?->best_tower_floor)->toBe(11);
});

it('records each member\'s level before and after the payout', function () {
    $user    = User::factory()->create();
    $pokemon = Pokemon::factory()->for($user)->withActiveMoves()->count(6)->create(['level' => 40]);
    $run     = TowerRun::factory()->for($user)->withTeam($pokemon)->create();
    $run->update(['team' => $run->team->mapMembers(fn (TowerTeamMember $member) => $member->pokemonId === $pokemon[0]->id ? $member->withExperienceSaved(2_500) : $member)]);

    new QuitTowerRunAction()->handle($run);

    $members = $run->fresh()?->team->members ?? [];

    expect($pokemon[0]->fresh()?->level)->toBe(42)
        ->and([$members[0]->paidFromLevel, $members[0]->paidToLevel])->toBe([40, 42])
        ->and([$members[1]->paidFromLevel, $members[1]->paidToLevel])->toBe([40, 40]);
});

it('refuses while the run\'s battle is ongoing', function () {
    $user   = User::factory()->create();
    $battle = Battle::factory()->for($user)->create(['type' => BattleType::BATTLE_TOWER, 'status' => BattleStatus::ONGOING]);
    $run    = TowerRun::factory()->for($user)->create(['battle_id' => $battle->id]);

    try {
        new QuitTowerRunAction()->handle($run);
    } finally {
        expect($run->fresh()?->status)->toBe(TowerRunStatus::ACTIVE);
    }
})->throws(TowerBattleOngoingException::class);

it('refuses a run that has ended', function () {
    new QuitTowerRunAction()->handle(TowerRun::factory()->ended()->create());
})->throws(TowerRunNotActiveException::class);
