<?php

declare(strict_types=1);

namespace App\BattleTower\Mechanics;

use InvalidArgumentException;
use Shared\Helpers\RandomHelper;

final class TowerOpponentRoller
{
    public const string TRAINER_CLASS = 'Tower Trainer';

    /**
     * @param  list<string>  $names
     */
    public function rollTrainerName(array $names): string
    {
        throw_if($names === [], InvalidArgumentException::class, 'A Tower trainer needs at least one name to pick from.');

        return self::TRAINER_CLASS . ' ' . RandomHelper::pick($names);
    }
}
