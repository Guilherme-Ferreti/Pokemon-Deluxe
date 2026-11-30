<?php

declare(strict_types=1);

namespace Shared\Enums;

enum ListingStatus: string
{
    case OPEN      = 'open';
    case TRADED    = 'traded';
    case CANCELLED = 'cancelled';
    case EXPIRED   = 'expired';
}
