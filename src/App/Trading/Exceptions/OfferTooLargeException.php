<?php

declare(strict_types=1);

namespace App\Trading\Exceptions;

use Shared\Base\DomainException;

final class OfferTooLargeException extends DomainException
{
    public function __construct(int $maxPokemon, int $maxItems)
    {
        parent::__construct("An offer can hold at most {$maxPokemon} Pokémon and {$maxItems} different items.");
    }

    public function getKey(): string
    {
        return 'offer';
    }
}
