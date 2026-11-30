<?php

declare(strict_types=1);

namespace App\Trading\Mechanics;

use App\Trading\Enums\UntradeableReason;
use Shared\Models\Battle;
use Shared\Models\Pokemon;
use Shared\Models\TowerRun;
use Shared\ValueObjects\Combatant;

final class TradeabilityChecker
{
    public function check(Pokemon $pokemon, ?Battle $ongoingBattle, ?TowerRun $activeTowerRun): ?UntradeableReason
    {
        if ($pokemon->is_locked) {
            return UntradeableReason::LOCKED;
        }

        if ($pokemon->is_on_trade_hold) {
            return UntradeableReason::ON_TRADE_HOLD;
        }

        if ($ongoingBattle instanceof Battle && $this->isOnPlayerSide($pokemon, $ongoingBattle)) {
            return UntradeableReason::IN_BATTLE;
        }

        if ($activeTowerRun?->team->contains($pokemon->id) ?? false) {
            return UntradeableReason::IN_TOWER_RUN;
        }

        return null;
    }

    private function isOnPlayerSide(Pokemon $pokemon, Battle $battle): bool
    {
        return array_any($battle->state->playerSide->combatants, fn (Combatant $combatant) => $combatant->pokemonId === $pokemon->id);
    }
}
