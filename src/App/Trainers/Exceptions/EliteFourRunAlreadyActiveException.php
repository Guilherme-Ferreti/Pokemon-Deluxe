<?php

declare(strict_types=1);

namespace App\Trainers\Exceptions;

use Shared\Base\DomainException;
use Shared\Enums\Region;

final class EliteFourRunAlreadyActiveException extends DomainException
{
    public function __construct(Region $region)
    {
        parent::__construct("You're already in the middle of the {$region->label()} Elite Four. Finish or quit that run first.");
    }

    public function getKey(): string
    {
        return 'eliteFourRun';
    }
}
