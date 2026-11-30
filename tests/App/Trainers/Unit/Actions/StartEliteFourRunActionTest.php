<?php

declare(strict_types=1);

use App\Trainers\Actions\StartEliteFourRunAction;
use App\Trainers\Exceptions\BadgesMissingException;
use App\Trainers\Exceptions\EliteFourRunAlreadyActiveException;
use Shared\Enums\EliteFourRunStatus;
use Shared\Enums\Region;
use Shared\Models\EliteFourRun;
use Shared\Models\Trainer;
use Shared\Models\TrainerVictory;
use Shared\Models\User;

use function Pest\Laravel\assertDatabaseCount;

it('starts a run at the first member once every badge of the region is earned', function () {
    $user = User::factory()->create();

    foreach ([1, 2] as $position) {
        TrainerVictory::factory()->for($user)->for(Trainer::factory()->gymLeader(Region::JOHTO, position: $position))->create();
    }

    EliteFourRun::factory()->for($user)->ended(EliteFourRunStatus::QUIT)->atStage(3)->create(['region' => Region::JOHTO]);

    $run = new StartEliteFourRunAction()->handle($user, Region::JOHTO);

    assertDatabaseCount(EliteFourRun::class, 2);

    expect($run->region)->toBe(Region::JOHTO)
        ->and($run->stage)->toBe(1)
        ->and($run->status)->toBe(EliteFourRunStatus::ACTIVE);
});

it('refuses while a badge of the region is missing', function () {
    $user = User::factory()->create();
    TrainerVictory::factory()->for($user)->for(Trainer::factory()->gymLeader(Region::KANTO, position: 1))->create();
    Trainer::factory()->gymLeader(Region::KANTO, position: 2)->create();
    TrainerVictory::factory()->for($user)->for(Trainer::factory()->gymLeader(Region::JOHTO, position: 2))->create();

    try {
        new StartEliteFourRunAction()->handle($user, Region::KANTO);
    } finally {
        assertDatabaseCount(EliteFourRun::class, 0);
    }
})->throws(BadgesMissingException::class, 'Earn all Kanto badges to challenge its Elite Four.');

it('refuses a second active run', function () {
    $user = User::factory()->create();
    TrainerVictory::factory()->for($user)->for(Trainer::factory()->gymLeader(Region::KANTO))->create();
    EliteFourRun::factory()->for($user)->create(['region' => Region::JOHTO]);

    try {
        new StartEliteFourRunAction()->handle($user, Region::KANTO);
    } finally {
        assertDatabaseCount(EliteFourRun::class, 1);
    }
})->throws(EliteFourRunAlreadyActiveException::class);
