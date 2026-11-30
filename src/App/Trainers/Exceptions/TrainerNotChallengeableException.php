<?php

declare(strict_types=1);

namespace App\Trainers\Exceptions;

use Shared\Base\DomainException;

final class TrainerNotChallengeableException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Gym leaders, the Elite Four and Champions are challenged from the Gyms page.');
    }

    public function getKey(): string
    {
        return 'trainer';
    }
}
