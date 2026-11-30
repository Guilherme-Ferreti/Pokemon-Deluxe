<?php

declare(strict_types=1);

namespace App\Battle\Pipes\Turn;

use App\Battle\Data\TurnData;
use App\Battle\Enums\Side;
use Closure;
use Shared\Enums\BattleLogKind;
use Shared\ValueObjects\Combatant;

final class SendOutNextOpponent
{
    /**
     * @param  Closure(TurnData): TurnData  $next
     */
    public function handle(TurnData $turn, Closure $next): TurnData
    {
        $opponentSide = $turn->state->opponentSide;

        if (! $opponentSide->activeCombatant()->isFainted() || ! $opponentSide->hasCombatantsLeft()) {
            return $next($turn);
        }

        $nextIndex = array_find_key($opponentSide->combatants, fn (Combatant $combatant) => ! $combatant->isFainted());

        $turn->state = $turn->state->withOpponentSide($opponentSide->withActiveIndex($nextIndex));
        $turn->replaceActiveCombatant(Side::OPPONENT, $turn->activeCombatant(Side::OPPONENT)->withEnteredField());

        $turn->log(BattleLogKind::EVENT, "{$turn->state->trainerName} sent out {$turn->displayName(Side::OPPONENT, atStart: true)}!");

        return $next($turn);
    }
}
