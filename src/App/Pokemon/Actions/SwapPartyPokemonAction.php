<?php

declare(strict_types=1);

namespace App\Pokemon\Actions;

use App\Battle\Exceptions\BattleAlreadyInProgressException;
use App\Pokemon\Exceptions\PokemonAlreadyInPartyException;
use App\Pokemon\Exceptions\PokemonNotInPartyException;
use App\Pokemon\Exceptions\PokemonOnTradeHoldException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Shared\Models\Pokemon;
use Shared\Models\User;

final class SwapPartyPokemonAction
{
    private Pokemon $joining;

    private Pokemon $leaving;

    private User $owner;

    public function handle(Pokemon $joining, Pokemon $leaving): void
    {
        $this->joining = $joining;
        $this->leaving = $leaving;

        $this->ensureBothHaveTheSameOwner();

        DB::transaction(function (): void {
            $this->lockOwner();

            $this->joining->refresh();
            $this->leaving->refresh();

            $this->ensureNoBattleIsOngoing();

            $this->ensureJoiningIsNotOnTradeHold();

            $this->ensureJoiningIsNotInParty();

            $this->ensureLeavingIsInParty();

            $partyPosition = $this->leaving->party_position;

            $this->leaving->update(['in_party' => false, 'party_position' => null]);
            $this->joining->update(['in_party' => true, 'party_position' => $partyPosition]);
        });
    }

    private function ensureBothHaveTheSameOwner(): void
    {
        throw_if($this->joining->user_id !== $this->leaving->user_id, InvalidArgumentException::class, 'Only Pokémon of the same owner can be swapped.');
    }

    private function lockOwner(): void
    {
        $this->owner = User::query()->whereKey($this->leaving->user_id)->lockForUpdate()->firstOrFail();
    }

    private function ensureNoBattleIsOngoing(): void
    {
        throw_if($this->owner->battles()->ongoing()->exists(), BattleAlreadyInProgressException::class);
    }

    private function ensureJoiningIsNotOnTradeHold(): void
    {
        throw_if($this->joining->is_on_trade_hold, fn () => new PokemonOnTradeHoldException($this->joining->getDisplayName()));
    }

    private function ensureJoiningIsNotInParty(): void
    {
        throw_if($this->joining->in_party, fn () => new PokemonAlreadyInPartyException($this->joining->getDisplayName()));
    }

    private function ensureLeavingIsInParty(): void
    {
        throw_unless($this->leaving->in_party, fn () => new PokemonNotInPartyException($this->leaving->getDisplayName()));
    }
}
