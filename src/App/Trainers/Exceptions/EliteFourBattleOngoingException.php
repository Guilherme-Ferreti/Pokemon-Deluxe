<?php

declare(strict_types=1);

namespace App\Trainers\Exceptions;

use Shared\Base\DomainException;

final class EliteFourBattleOngoingException extends DomainException
{
    public function __construct()
    {
        parent::__construct("You can't quit in the middle of a battle. Run from the battle instead.");
    }

    public function getKey(): string
    {
        return 'eliteFourRun';
    }
}
