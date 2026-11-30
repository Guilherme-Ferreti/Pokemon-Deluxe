<?php

declare(strict_types=1);

use App\Social\Queries\LatestCapturesQuery;
use Shared\Models\CaptureFeedEntry;

use function Pest\Laravel\travel;

it('lists the newest captures first', function () {
    $oldest = CaptureFeedEntry::factory()->create();
    travel(1)->minutes();
    $middle = CaptureFeedEntry::factory()->create();
    travel(1)->minutes();
    $newest = CaptureFeedEntry::factory()->create();

    expect(new LatestCapturesQuery()->handle()->pluck('id')->all())->toBe([$newest->id, $middle->id, $oldest->id]);
});
