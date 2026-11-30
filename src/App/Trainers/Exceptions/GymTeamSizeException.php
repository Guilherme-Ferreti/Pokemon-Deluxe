<?php

declare(strict_types=1);

namespace App\Trainers\Exceptions;

use Shared\Base\DomainException;

final class GymTeamSizeException extends DomainException
{
    public function __construct(int $leaderTeamSize)
    {
        parent::__construct("Choose 1 to {$leaderTeamSize} Pokémon for this gym.");
    }

    public function getKey(): string
    {
        return 'pokemonIds';
    }
}
