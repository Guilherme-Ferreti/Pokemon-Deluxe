<?php

declare(strict_types=1);

namespace App\Trading\Exceptions;

use Shared\Base\DomainException;

final class EmptyOfferException extends DomainException
{
    public function __construct()
    {
        parent::__construct('An offer needs at least one Pokémon or item.');
    }

    public function getKey(): string
    {
        return 'offer';
    }
}
