<?php

declare(strict_types=1);

namespace App\BattleTower\Exceptions;

use Shared\Base\DomainException;

final class TowerRunAlreadyActiveException extends DomainException
{
    public function __construct()
    {
        parent::__construct("You're already climbing the Battle Tower. Finish or quit that run first.");
    }

    public function getKey(): string
    {
        return 'towerRun';
    }
}
