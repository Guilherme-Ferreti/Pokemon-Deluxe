<?php

declare(strict_types=1);

use App\BattleTower\Actions\ClimbTowerFloorAction;
use App\Trainers\Actions\ChallengeGymAction;
use App\Trainers\Actions\ChallengeTrainerAction;
use App\Trainers\Actions\ContinueEliteFourRunAction;
use Shared\Enums\BattleStatus;
use Shared\Enums\Region;
use Shared\Models\EliteFourRun;
use Shared\Models\Move;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\TowerRun;
use Shared\Models\Trainer;
use Shared\Models\TrainerPokemon;
use Shared\Models\User;
use Shared\ValueObjects\ExperienceGain;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user    = User::factory()->create();
    $this->tackle  = Move::factory()->create();
    $this->pikachu = Pokemon::factory()->for($this->user)->for(Species::factory()->create(['name' => 'Pikachu']))->inParty()->regular()->withActiveMoves()->create(['party_position' => 1, 'level' => 40]);
});

it('shows the money and XP on the win screen of a trainer battle', function () {
    $trainer = Trainer::factory()->create(['name' => 'Bob', 'trainer_class' => 'Hiker', 'payout' => 1_800]);
    TrainerPokemon::factory()->for($trainer)->create(['level' => 20, 'move_slugs' => [$this->tackle->slug]]);
    $battle = new ChallengeTrainerAction()->handle($this->user, $trainer);
    $battle->update([
        'status' => BattleStatus::WON,
        'state'  => $battle->state->withExperienceGains([new ExperienceGain(0, 612, 40, 40, isFromExperienceShare: false, isAtMaxLevel: false)]),
    ]);

    actingAs($this->user);

    visit(route('battle.web.show'))
        ->assertNoSmoke()
        ->assertSeeIn('@battle-result-card__title', 'You beat Hiker Bob!')
        ->assertSeeIn('@battle-result-rewards__money-indicator', '+ ₽ 900')
        ->assertSeeIn('@battle-result-rewards__money-indicator', 'Reduced from ₽ 1,800: your team outlevels Hiker Bob.')
        ->assertSeeIn('@battle-result-card__xp-gain-1-item', 'Pikachu')
        ->assertSeeIn('@battle-result-card__xp-gain-1-item', '+612 XP')
        ->assertPresent('@battle-result-card__back-to-trainers-link')
        ->assertNoJavascriptErrors();
});

it('says what forfeiting costs for each kind of trainer battle', function (Closure $startBattle, string $expectedTitle, string $expectedDescription) {
    $startBattle($this->user, $this->pikachu, $this->tackle);

    actingAs($this->user);

    visit(route('battle.web.show'))
        ->assertNoSmoke()
        ->click('@battle-forfeit-button')
        ->assertSeeIn('@battle-forfeit-button__dialog', $expectedTitle)
        ->assertSeeIn('@battle-forfeit-button__dialog', $expectedDescription)
        ->assertNoJavascriptErrors();
})->with([
    'trainer' => [
        function (User $user, Pokemon $pikachu, Move $tackle) {
            $trainer = Trainer::factory()->create(['name' => 'Bob', 'trainer_class' => 'Hiker']);
            TrainerPokemon::factory()->for($trainer)->create(['move_slugs' => [$tackle->slug]]);
            new ChallengeTrainerAction()->handle($user, $trainer);
        },
        'Forfeit against Hiker Bob?',
        'Forfeiting counts as a loss: no money, but your Pokémon keep the XP for opponents they knocked out.',
    ],
    'gym' => [
        function (User $user, Pokemon $pikachu, Move $tackle) {
            $brock = Trainer::factory()->gymLeader(Region::KANTO)->create(['name' => 'Brock']);
            TrainerPokemon::factory()->for($brock)->create(['move_slugs' => [$tackle->slug]]);
            new ChallengeGymAction()->handle($user, $brock, [$pikachu->id]);
        },
        'Forfeit against Brock?',
        'Forfeiting counts as a loss: no money and no badge, but your Pokémon keep the XP they earned.',
    ],
    'Elite Four' => [
        function (User $user, Pokemon $pikachu, Move $tackle) {
            Trainer::factory()->eliteFourMember(Region::KANTO, position: 1)->create(['name' => 'Lorelei']);
            TrainerPokemon::factory()->for(Trainer::factory()->eliteFourMember(Region::KANTO, position: 2)->create(['name' => 'Bruno']))->create(['move_slugs' => [$tackle->slug]]);
            new ContinueEliteFourRunAction()->handle(EliteFourRun::factory()->for($user)->atStage(2)->create());
        },
        'Forfeit against Bruno?',
        'Forfeiting counts as a loss and ends your Elite Four run. Next time you start again from Lorelei.',
    ],
    'Battle Tower' => [
        function (User $user, Pokemon $pikachu, Move $tackle) {
            Species::factory()->withBaseMoves()->create(['is_legendary' => false, 'is_mythical' => false]);
            new ClimbTowerFloorAction()->handle(TowerRun::factory()->for($user)->atFloor(38)->create());
        },
        'Forfeit floor 38?',
        'Forfeiting counts as a loss and ends your Tower run. Your saved XP and Battle Points are paid out.',
    ],
]);

it('shows the cleared floor with its Battle Point and climbs the next floor from the end screen', function () {
    Species::factory()->withBaseMoves()->create(['is_legendary' => false, 'is_mythical' => false]);
    $run    = TowerRun::factory()->for($this->user)->atFloor(38)->create(['battle_points_earned' => 52]);
    $battle = new ClimbTowerFloorAction()->handle($run);
    $battle->update(['status' => BattleStatus::WON]);
    $run->update(['floor' => 39, 'battle_points_earned' => 53]);

    actingAs($this->user);

    visit(route('battle.web.show'))
        ->assertNoSmoke()
        ->assertSeeIn('@battle-header__title', 'Battle Tower · Floor 38')
        ->assertSeeIn('@battle-result-card__title', 'Floor 38 cleared!')
        ->assertSeeIn('@battle-result-card__description', 'Next: floor 39 · checkpoint at floor 45 (full heal). HP carries over.')
        ->assertSeeIn('@battle-result-rewards__battle-points-indicator', '+ 1 Battle Point')
        ->click('@battle-result-card__next-floor-button')
        ->wait(1)
        ->assertSeeIn('@battle-header__title', 'Battle Tower · Floor 39')
        ->assertNoJavascriptErrors();
});
