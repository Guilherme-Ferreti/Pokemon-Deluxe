<?php

declare(strict_types=1);

namespace App\Trainers\Exceptions;

use Shared\Base\DomainException;

final class NotAGymLeaderException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Only gym leaders can be challenged to a gym battle.');
    }

    public function getKey(): string
    {
        return 'trainer';
    }
}
