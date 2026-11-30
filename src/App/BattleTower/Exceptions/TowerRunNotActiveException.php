<?php

declare(strict_types=1);

namespace App\BattleTower\Exceptions;

use Shared\Base\DomainException;

final class TowerRunNotActiveException extends DomainException
{
    public function __construct()
    {
        parent::__construct('You have no Battle Tower run in progress.');
    }

    public function getKey(): string
    {
        return 'towerRun';
    }
}
