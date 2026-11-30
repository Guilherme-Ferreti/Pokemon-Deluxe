<?php

declare(strict_types=1);

use App\BattleTower\Actions\ClimbTowerFloorAction;
use App\BattleTower\Actions\EndTowerRunAction;
use App\Trainers\Actions\ChallengeGymAction;
use App\Trainers\Actions\ChallengeTrainerAction;
use App\Trainers\Actions\ContinueEliteFourRunAction;
use Inertia\Testing\AssertableInertia as Assert;
use Shared\Enums\BattleStatus;
use Shared\Enums\PokemonType;
use Shared\Enums\Region;
use Shared\Models\EliteFourRun;
use Shared\Models\Move;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\TowerRun;
use Shared\Models\Trainer;
use Shared\Models\TrainerPokemon;
use Shared\Models\TrainerVictory;
use Shared\Models\User;
use Shared\ValueObjects\TowerTeamMember;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\travel;

beforeEach(function () {
    $this->user   = User::factory()->create();
    $this->tackle = Move::factory()->create();
    $this->leader = Pokemon::factory()->for($this->user)->inParty()->withActiveMoves()->create(['party_position' => 1, 'level' => 40]);
});

it('shows a trainer battle with the trainer, the whole team and no balls', function () {
    $trainer = Trainer::factory()->create(['name' => 'Bob', 'trainer_class' => 'Hiker', 'sprite' => 'https://example.com/hiker.png']);
    TrainerPokemon::factory()->for($trainer)->count(2)->sequence(['position' => 1], ['position' => 2])->create(['move_slugs' => [$this->tackle->slug]]);
    new ChallengeTrainerAction()->handle($this->user, $trainer);

    actingAs($this->user)
        ->get(route('battle.web.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('trainer', [
                'name'        => 'Hiker Bob',
                'shortName'   => 'Hiker Bob',
                'sprite'      => 'https://example.com/hiker.png',
                'description' => 'Trainer battle',
            ])
            ->has('opponent.team', 2)
            ->where('opponent.team.1.isRevealed', true)
            ->where('pokeballs', [])
            ->where('towerRun', null)
            ->where('eliteFourRun', null));
});

it('pays the money reward on a won trainer battle, reduced when the team outlevels the trainer', function () {
    $trainer = Trainer::factory()->create(['payout' => 1_800]);
    TrainerPokemon::factory()->for($trainer)->create(['level' => 20, 'move_slugs' => [$this->tackle->slug]]);
    $battle = new ChallengeTrainerAction()->handle($this->user, $trainer);
    $battle->update(['status' => BattleStatus::WON]);

    actingAs($this->user)
        ->get(route('battle.web.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('result.money', ['amount' => 900, 'fullAmount' => 1_800])
            ->where('result.badge', null));
});

it('gives no money reward after a loss', function () {
    $trainer = Trainer::factory()->create();
    TrainerPokemon::factory()->for($trainer)->create(['move_slugs' => [$this->tackle->slug]]);
    $battle = new ChallengeTrainerAction()->handle($this->user, $trainer);
    $battle->update(['status' => BattleStatus::LOST]);

    actingAs($this->user)
        ->get(route('battle.web.show'))
        ->assertInertia(fn (Assert $page) => $page->where('result.money', null));
});

it('describes a gym battle and shows the badge reward, new only the first time', function (bool $isFirstWin) {
    $brock = Trainer::factory()->gymLeader(Region::KANTO, position: 1, gymType: PokemonType::ROCK)->create(['name' => 'Brock', 'badge_name' => 'Boulder Badge']);
    Trainer::factory()->gymLeader(Region::KANTO, position: 2)->create();
    TrainerPokemon::factory()->for($brock)->create(['move_slugs' => [$this->tackle->slug]]);

    if (! $isFirstWin) {
        TrainerVictory::factory()->for($this->user)->for($brock)->create(['first_won_at' => now()->subDay()]);
    }

    $battle = new ChallengeGymAction()->handle($this->user, $brock, [$this->leader->id]);

    if ($isFirstWin) {
        travel(1)->minutes();
        TrainerVictory::factory()->for($this->user)->for($brock)->create(['first_won_at' => now()]);
    }

    $battle->update(['status' => BattleStatus::WON]);

    actingAs($this->user)
        ->get(route('battle.web.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('trainer.name', 'Gym Leader Brock')
            ->where('trainer.shortName', 'Brock')
            ->where('trainer.description', 'Kanto Gym 1 · Rock')
            ->where('result.badge', [
                'name'             => 'Boulder Badge',
                'regionLabel'      => 'Kanto',
                'regionBadgeCount' => 1,
                'regionGymCount'   => 2,
                'isNew'            => $isFirstWin,
            ]));
})->with([
    'first win' => [true],
    'a rematch' => [false],
]);

it('shows the Elite Four steps and battle number while a member battle is ongoing', function () {
    foreach (['Lorelei', 'Bruno', 'Agatha', 'Lance'] as $index => $name) {
        TrainerPokemon::factory()->for(Trainer::factory()->eliteFourMember(Region::KANTO, position: $index + 1)->create(['name' => $name]))->create(['move_slugs' => [$this->tackle->slug]]);
    }
    Trainer::factory()->champion(Region::KANTO)->create(['name' => 'Blue']);
    $run = EliteFourRun::factory()->for($this->user)->atStage(2)->create();
    new ContinueEliteFourRunAction()->handle($run);

    actingAs($this->user)
        ->get(route('battle.web.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('trainer.name', 'Elite Four Bruno')
            ->where('trainer.shortName', 'Bruno')
            ->where('trainer.description', 'Kanto Elite Four · battle 2 of 5')
            ->where('eliteFourRun.firstMemberName', 'Lorelei')
            ->where('eliteFourRun.nextOpponentName', null)
            ->where('eliteFourRun.steps.0', ['name' => 'Lorelei', 'isBeaten' => true, 'isCurrent' => false])
            ->where('eliteFourRun.steps.1', ['name' => 'Bruno', 'isBeaten' => false, 'isCurrent' => true])
            ->where('eliteFourRun.steps.4', ['name' => 'Blue', 'isBeaten' => false, 'isCurrent' => false]));
});

it('shows the Tower floor and trainer during a Tower battle', function () {
    Species::factory()->withBaseMoves()->create(['is_legendary' => false, 'is_mythical' => false]);
    $run = TowerRun::factory()->for($this->user)->atFloor(38)->create(['battle_points_earned' => 52]);
    new ClimbTowerFloorAction()->handle($run);

    actingAs($this->user)
        ->get(route('battle.web.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('trainer.name', fn (string $name) => str_starts_with($name, 'Tower Trainer '))
            ->where('trainer.shortName', fn (string $name) => ! str_starts_with($name, 'Tower Trainer'))
            ->where('trainer.description', fn (string $description) => str_starts_with($description, 'Tower Trainer '))
            ->where('towerRun.floor', 38)
            ->where('towerRun.isRunActive', true));
});

it('shows the cleared floor, its points and the next checkpoint after a Tower win', function () {
    Species::factory()->withBaseMoves()->create(['is_legendary' => false, 'is_mythical' => false]);
    $run    = TowerRun::factory()->for($this->user)->atFloor(38)->create(['battle_points_earned' => 52]);
    $battle = new ClimbTowerFloorAction()->handle($run);
    $battle->update(['status' => BattleStatus::WON]);
    $run->update(['floor' => 39, 'battle_points_earned' => 53]);

    actingAs($this->user)
        ->get(route('battle.web.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('towerRun.floor', 38)
            ->where('towerRun.isRunActive', true)
            ->where('towerRun.isCheckpointCleared', false)
            ->where('towerRun.floorBattlePoints', 1)
            ->where('towerRun.floorsClimbed', 38)
            ->where('towerRun.battlePointsEarned', 53)
            ->where('towerRun.nextFloor', 39)
            ->where('towerRun.nextCheckpoint', 45)
            ->where('towerRun.paidExperience', [])
            ->where('result.money', null));
});

it('shows the run summary with the XP paid when a Tower battle ends the run', function () {
    Species::factory()->withBaseMoves()->create(['is_legendary' => false, 'is_mythical' => false]);
    $team = Pokemon::factory()->for($this->user)->withActiveMoves()->count(6)->create(['level' => 40]);
    $run  = TowerRun::factory()->for($this->user)->withTeam($team)->atFloor(38)->create(['battle_points_earned' => 72]);
    $run->update(['team' => $run->team->mapMembers(fn (TowerTeamMember $member) => $member->withExperienceSaved(2_500))]);
    $battle = new ClimbTowerFloorAction()->handle($run);
    $battle->update(['status' => BattleStatus::LOST]);
    new EndTowerRunAction()->handle($run->fresh());

    actingAs($this->user)
        ->get(route('battle.web.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('towerRun.floor', 38)
            ->where('towerRun.isRunActive', false)
            ->where('towerRun.floorsClimbed', 37)
            ->where('towerRun.isNewBest', true)
            ->has('towerRun.paidExperience', 6)
            ->where('towerRun.paidExperience.0.earnedExperience', 2_500)
            ->where('towerRun.paidExperience.0.levelBefore', 40)
            ->where('towerRun.paidExperience.0.levelAfter', 42));
});
