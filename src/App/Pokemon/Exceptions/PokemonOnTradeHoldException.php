<?php

declare(strict_types=1);

namespace App\Pokemon\Exceptions;

use Shared\Base\DomainException;

final class PokemonOnTradeHoldException extends DomainException
{
    public function __construct(string $pokemonName)
    {
        parent::__construct("{$pokemonName} is on trade hold. Cancel its listing or withdraw its offer first.");
    }

    public function getKey(): string
    {
        return 'pokemon';
    }
}
