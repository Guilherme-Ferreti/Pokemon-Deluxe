<?php

declare(strict_types=1);

namespace App\Trading\Exceptions;

use Shared\Base\DomainException;

final class OfferAlreadyMadeException extends DomainException
{
    public function __construct()
    {
        parent::__construct('You already have an offer on this listing. Withdraw it to make a new one.');
    }

    public function getKey(): string
    {
        return 'offer';
    }
}
