<?php

declare(strict_types=1);

namespace Shared\Enums;

enum TowerRunStatus: string
{
    case ACTIVE = 'active';
    case ENDED  = 'ended';
}
