<?php

declare(strict_types=1);

namespace App\Trading\Exceptions;

use Shared\Base\DomainException;

final class TradeBoxFullException extends DomainException
{
    public function __construct(string $whoseBox)
    {
        parent::__construct("{$whoseBox} Box is full, so this trade can't happen.");
    }

    public function getKey(): string
    {
        return 'box';
    }
}
