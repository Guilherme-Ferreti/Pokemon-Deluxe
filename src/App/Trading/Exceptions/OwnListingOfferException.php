<?php

declare(strict_types=1);

namespace App\Trading\Exceptions;

use Shared\Base\DomainException;

final class OwnListingOfferException extends DomainException
{
    public function __construct()
    {
        parent::__construct('You can\'t make an offer on your own listing.');
    }

    public function getKey(): string
    {
        return 'offer';
    }
}
