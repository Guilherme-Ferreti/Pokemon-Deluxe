<?php

declare(strict_types=1);

namespace App\Trading\Enums;

enum UntradeableReason: string
{
    case LOCKED        = 'locked';
    case ON_TRADE_HOLD = 'on_trade_hold';
    case IN_BATTLE     = 'in_battle';
    case IN_TOWER_RUN  = 'in_tower_run';

    public function label(): string
    {
        return match ($this) {
            self::LOCKED        => 'Locked',
            self::ON_TRADE_HOLD => 'In a trade',
            self::IN_BATTLE     => 'In a battle',
            self::IN_TOWER_RUN  => 'In a Tower run',
        };
    }

    public function reason(): string
    {
        return match ($this) {
            self::LOCKED        => 'It is locked. Unlock it first',
            self::ON_TRADE_HOLD => 'It is already in a listing or an offer',
            self::IN_BATTLE     => 'It is taking part in a battle. Finish the battle first',
            self::IN_TOWER_RUN  => 'It is in a Battle Tower run. Quit the run first',
        };
    }
}
