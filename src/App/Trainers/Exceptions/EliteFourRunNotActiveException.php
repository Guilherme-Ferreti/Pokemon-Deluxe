<?php

declare(strict_types=1);

namespace App\Trainers\Exceptions;

use Shared\Base\DomainException;

final class EliteFourRunNotActiveException extends DomainException
{
    public function __construct()
    {
        parent::__construct('You have no Elite Four run in progress.');
    }

    public function getKey(): string
    {
        return 'eliteFourRun';
    }
}
