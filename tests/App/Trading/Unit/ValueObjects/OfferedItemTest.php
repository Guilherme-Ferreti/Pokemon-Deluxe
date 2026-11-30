<?php

declare(strict_types=1);

use App\Trading\ValueObjects\OfferedItem;
use Shared\Models\Pokeball;

it('refuses a quantity below 1', function () {
    new OfferedItem(Pokeball::factory()->create(), 0);
})->throws(InvalidArgumentException::class);
