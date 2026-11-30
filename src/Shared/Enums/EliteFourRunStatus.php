<?php

declare(strict_types=1);

namespace Shared\Enums;

enum EliteFourRunStatus: string
{
    case ACTIVE = 'active';
    case WON    = 'won';
    case LOST   = 'lost';
    case QUIT   = 'quit';
}
