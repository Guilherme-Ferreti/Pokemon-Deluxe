<?php

declare(strict_types=1);

namespace App\BattleTower\Exceptions;

use Shared\Base\DomainException;

final class PokemonInTowerRunException extends DomainException
{
    public function __construct(string $pokemonName)
    {
        parent::__construct("{$pokemonName} is in a Battle Tower run. Quit the run first.");
    }

    public function getKey(): string
    {
        return 'pokemon';
    }
}
