<?php

declare(strict_types=1);

namespace App\BattleTower\Exceptions;

use Shared\Base\DomainException;

final class TowerBattleOngoingException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Finish or forfeit your Tower battle first.');
    }

    public function getKey(): string
    {
        return 'towerRun';
    }
}
