<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Shared\Enums\ListingStatus;
use Shared\Models\TradeListing;

it('expires only open listings past their expiry', function () {
    Notification::fake();

    $pastDue   = TradeListing::factory()->expiringAt(now()->subMinute())->create();
    $dueNow    = TradeListing::factory()->expiringAt(now())->create();
    $stillOpen = TradeListing::factory()->expiringAt(now()->addMinute())->create();
    $traded    = TradeListing::factory()->withStatus(ListingStatus::TRADED)->expiringAt(now()->subDay())->create();

    expect(Artisan::call('trading:expire-listings'))->toBe(0)
        ->and($pastDue->fresh()->status)->toBe(ListingStatus::EXPIRED)
        ->and($dueNow->fresh()->status)->toBe(ListingStatus::EXPIRED)
        ->and($stillOpen->fresh()->status)->toBe(ListingStatus::OPEN)
        ->and($traded->fresh()->status)->toBe(ListingStatus::TRADED);
});

it('is scheduled every five minutes', function () {
    Artisan::call('schedule:list');

    expect(Artisan::output())->toMatch('/\*\/5\s+\*\s+\*\s+\*\s+\*\s+php artisan trading:expire-listings/');
});
