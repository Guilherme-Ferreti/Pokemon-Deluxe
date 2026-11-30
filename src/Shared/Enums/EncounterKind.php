<?php

declare(strict_types=1);

namespace Shared\Enums;

enum EncounterKind: string
{
    case POKEMON = 'pokemon';
    case TRAINER = 'trainer';
}
