<?php

declare(strict_types=1);

namespace Shared\Enums;

enum Region: string
{
    case KANTO  = 'kanto';
    case JOHTO  = 'johto';
    case HOENN  = 'hoenn';
    case SINNOH = 'sinnoh';
    case UNOVA  = 'unova';
    case KALOS  = 'kalos';
    case ALOLA  = 'alola';
    case GALAR  = 'galar';
    case PALDEA = 'paldea';

    public function label(): string
    {
        return match ($this) {
            self::KANTO  => 'Kanto',
            self::JOHTO  => 'Johto',
            self::HOENN  => 'Hoenn',
            self::SINNOH => 'Sinnoh',
            self::UNOVA  => 'Unova',
            self::KALOS  => 'Kalos',
            self::ALOLA  => 'Alola',
            self::GALAR  => 'Galar',
            self::PALDEA => 'Paldea',
        };
    }

    public function generation(): Generation
    {
        return match ($this) {
            self::KANTO  => Generation::I,
            self::JOHTO  => Generation::II,
            self::HOENN  => Generation::III,
            self::SINNOH => Generation::IV,
            self::UNOVA  => Generation::V,
            self::KALOS  => Generation::VI,
            self::ALOLA  => Generation::VII,
            self::GALAR  => Generation::VIII,
            self::PALDEA => Generation::IX,
        };
    }
}
