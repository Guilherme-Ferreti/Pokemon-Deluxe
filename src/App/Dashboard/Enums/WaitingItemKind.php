<?php

declare(strict_types=1);

namespace App\Dashboard\Enums;

enum WaitingItemKind: string
{
    case BATTLE         = 'battle';
    case EGGS           = 'eggs';
    case REWARDS        = 'rewards';
    case OFFERS         = 'offers';
    case TOWER_RUN      = 'tower-run';
    case EXPLORE        = 'explore';
    case DAILY_MISSIONS = 'daily-missions';
}
