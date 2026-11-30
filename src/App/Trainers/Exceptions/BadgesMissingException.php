<?php

declare(strict_types=1);

namespace App\Trainers\Exceptions;

use Shared\Base\DomainException;
use Shared\Enums\Region;

final class BadgesMissingException extends DomainException
{
    public function __construct(Region $region)
    {
        parent::__construct("Earn all {$region->label()} badges to challenge its Elite Four.");
    }

    public function getKey(): string
    {
        return 'region';
    }
}
