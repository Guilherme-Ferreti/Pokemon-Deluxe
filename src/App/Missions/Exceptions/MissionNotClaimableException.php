<?php

declare(strict_types=1);

namespace App\Missions\Exceptions;

use Shared\Base\DomainException;
use Shared\Models\UserMission;

final class MissionNotClaimableException extends DomainException
{
    public function __construct(UserMission $mission)
    {
        parent::__construct($mission->claimed_at !== null
            ? 'This reward was already claimed.'
            : 'Finish this mission before claiming its reward.');
    }

    public function getKey(): string
    {
        return 'mission';
    }
}
