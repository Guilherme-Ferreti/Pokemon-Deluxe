<?php

declare(strict_types=1);

namespace App\Trading\Exceptions;

use Shared\Base\DomainException;

final class OfferNotPendingException extends DomainException
{
    public function __construct()
    {
        parent::__construct('This offer is no longer pending.');
    }

    public function getKey(): string
    {
        return 'offer';
    }
}
