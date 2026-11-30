<?php

declare(strict_types=1);

namespace App\Missions\Exceptions;

use Shared\Base\DomainException;

final class RerollAlreadyUsedException extends DomainException
{
    public function __construct()
    {
        parent::__construct("You've already used today's reroll. You get a new one tomorrow.");
    }

    public function getKey(): string
    {
        return 'mission';
    }
}
