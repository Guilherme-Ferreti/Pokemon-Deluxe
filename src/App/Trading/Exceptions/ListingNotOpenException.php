<?php

declare(strict_types=1);

namespace App\Trading\Exceptions;

use Shared\Base\DomainException;

final class ListingNotOpenException extends DomainException
{
    public function __construct()
    {
        parent::__construct('This listing is no longer open.');
    }

    public function getKey(): string
    {
        return 'listing';
    }
}
