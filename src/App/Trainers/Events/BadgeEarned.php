<?php

declare(strict_types=1);

namespace App\Trainers\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Shared\Enums\Region;

final readonly class BadgeEarned implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public string $userId,
        public string $leaderId,
        public Region $region,
        public int $regionBadgeCount,
    ) {}
}
