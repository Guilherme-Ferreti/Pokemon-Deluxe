<?php

declare(strict_types=1);

use Shared\Enums\BattleStatus;
use Shared\Enums\CatchSource;
use Shared\Models\Battle;
use Shared\Models\CaptureFeedEntry;
use Shared\Models\Species;
use Shared\Models\User;

use function Pest\Laravel\actingAs;

it('loads the dashboard page without errors', function () {
    actingAs(User::factory()->create(['name' => 'Ash']));

    visit(route('dashboard.web.home'))
        ->assertNoSmoke()
        ->assertNoAccessibilityIssues()
        ->assertSeeIn('@page-header__title', 'Welcome back, Ash!');
});

it('shows the latest captures and recent trades once they load', function () {
    $misty = User::factory()->create(['name' => 'Misty']);
    CaptureFeedEntry::factory()->for($misty)->for(Species::factory()->create(['name' => 'Gyarados']))->create(['level' => 34, 'is_shiny' => false, 'source' => CatchSource::WILD]);
    Battle::factory()->for($player = User::factory()->create())->create(['status' => BattleStatus::WON]);

    actingAs($player);

    visit(route('dashboard.web.home'))
        ->wait(1)
        ->assertSeeIn('@latest-captures-card', 'Misty caught Gyarados Lv 34')
        ->assertSeeIn('@recent-trades-card__empty-state', 'No trades yet.')
        ->assertSeeIn('@waiting-for-you-card__empty-state', 'All caught up.')
        ->assertNoJavascriptErrors();
});
