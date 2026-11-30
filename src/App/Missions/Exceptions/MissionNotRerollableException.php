<?php

declare(strict_types=1);

namespace App\Missions\Exceptions;

use Shared\Base\DomainException;

final class MissionNotRerollableException extends DomainException
{
    public function __construct()
    {
        parent::__construct("Only today's unfinished daily missions can be rerolled.");
    }

    public function getKey(): string
    {
        return 'mission';
    }
}
