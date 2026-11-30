<?php

declare(strict_types=1);

namespace Shared\Enums;

enum TrainerCategory: string
{
    case TOWNSFOLK = 'townsfolk';
    case OUTDOORS  = 'outdoors';
    case WATER     = 'water';
    case FIGHTERS  = 'fighters';
    case MYSTICS   = 'mystics';
    case EXPERTS   = 'experts';

    public function label(): string
    {
        return match ($this) {
            self::TOWNSFOLK => 'Townsfolk',
            self::OUTDOORS  => 'Outdoors',
            self::WATER     => 'Water',
            self::FIGHTERS  => 'Fighters',
            self::MYSTICS   => 'Mystics',
            self::EXPERTS   => 'Experts',
        };
    }
}
