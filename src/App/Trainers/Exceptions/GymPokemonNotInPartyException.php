<?php

declare(strict_types=1);

namespace App\Trainers\Exceptions;

use Shared\Base\DomainException;

final class GymPokemonNotInPartyException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Gym battles only take Pokémon from your party.');
    }

    public function getKey(): string
    {
        return 'pokemonIds';
    }
}
