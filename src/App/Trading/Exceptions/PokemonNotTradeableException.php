<?php

declare(strict_types=1);

namespace App\Trading\Exceptions;

use App\Trading\Enums\UntradeableReason;
use Shared\Base\DomainException;

final class PokemonNotTradeableException extends DomainException
{
    public function __construct(string $pokemonName, UntradeableReason $reason)
    {
        parent::__construct("{$pokemonName} can't be traded. {$reason->reason()}.");
    }

    public function getKey(): string
    {
        return 'pokemon';
    }
}
