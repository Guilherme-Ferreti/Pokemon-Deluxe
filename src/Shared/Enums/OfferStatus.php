<?php

declare(strict_types=1);

namespace Shared\Enums;

enum OfferStatus: string
{
    case PENDING   = 'pending';
    case ACCEPTED  = 'accepted';
    case DECLINED  = 'declined';
    case WITHDRAWN = 'withdrawn';
}
