<?php

declare(strict_types=1);

namespace Shared\Enums;

enum TrainerRole: string
{
    case TRAINER    = 'trainer';
    case GYM_LEADER = 'gym-leader';
    case ELITE_FOUR = 'elite-four';
    case CHAMPION   = 'champion';
}
