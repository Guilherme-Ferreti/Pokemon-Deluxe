<?php

declare(strict_types=1);

use App\Missions\Listeners\AdvanceMissionsOnTradeCompleted;
use App\Trading\Events\TradeCompleted;
use Shared\Enums\MissionGoal;
use Shared\Models\User;
use Shared\Models\UserMission;

it('advances make trades by one for both players', function () {
    $seller         = User::factory()->create();
    $offerer        = User::factory()->create();
    $sellerMission  = UserMission::factory()->for($seller)->create(['goal' => MissionGoal::MAKE_TRADES, 'target' => 3]);
    $offererMission = UserMission::factory()->for($offerer)->create(['goal' => MissionGoal::MAKE_TRADES, 'target' => 3]);

    new AdvanceMissionsOnTradeCompleted()->handle(new TradeCompleted(
        listingId: 'listing-id',
        offerId: 'offer-id',
        sellerId: $seller->id,
        offererId: $offerer->id,
    ));

    expect($sellerMission->fresh()?->progress)->toBe(1)
        ->and($offererMission->fresh()?->progress)->toBe(1);
});
