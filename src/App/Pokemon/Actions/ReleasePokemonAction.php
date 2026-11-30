<?php

declare(strict_types=1);

namespace App\Pokemon\Actions;

use App\Battle\Exceptions\BattleAlreadyInProgressException;
use App\BattleTower\Exceptions\PokemonInTowerRunException;
use App\BattleTower\Queries\ActiveTowerRunQuery;
use App\Pokemon\Exceptions\PartyCannotBeEmptyException;
use App\Pokemon\Exceptions\PokemonLockedException;
use App\Pokemon\Exceptions\PokemonOnTradeHoldException;
use Illuminate\Support\Facades\DB;
use Shared\Models\Pokemon;
use Shared\Models\User;

final class ReleasePokemonAction
{
    private Pokemon $pokemon;

    private User $owner;

    public function handle(Pokemon $pokemon): void
    {
        $this->pokemon = $pokemon;

        DB::transaction(function (): void {
            $this->lockOwner();

            $this->pokemon->refresh();

            $this->ensureNoBattleIsOngoing();

            $this->ensurePokemonIsNotLocked();

            $this->ensurePokemonIsNotOnTradeHold();

            $this->ensurePokemonIsNotInATowerRun();

            $this->ensurePartyKeepsAPokemon();

            $this->pokemon->delete();

            $this->closePartyGapAt($this->pokemon->party_position);
        });
    }

    private function lockOwner(): void
    {
        $this->owner = User::query()->whereKey($this->pokemon->user_id)->lockForUpdate()->firstOrFail();
    }

    private function closePartyGapAt(?int $partyPosition): void
    {
        if ($partyPosition === null) {
            return;
        }

        $this->owner->pokemon()->inParty()->where('party_position', '>', $partyPosition)->decrement('party_position');
    }

    private function ensureNoBattleIsOngoing(): void
    {
        throw_if($this->owner->battles()->ongoing()->exists(), BattleAlreadyInProgressException::class);
    }

    private function ensurePokemonIsNotLocked(): void
    {
        throw_if($this->pokemon->is_locked, fn () => new PokemonLockedException($this->pokemon->getDisplayName()));
    }

    private function ensurePokemonIsNotOnTradeHold(): void
    {
        throw_if($this->pokemon->is_on_trade_hold, fn () => new PokemonOnTradeHoldException($this->pokemon->getDisplayName()));
    }

    private function ensurePokemonIsNotInATowerRun(): void
    {
        $isInTowerRun = new ActiveTowerRunQuery()->handle($this->owner)->first()?->team->contains($this->pokemon->id) ?? false;

        throw_if($isInTowerRun, fn () => new PokemonInTowerRunException($this->pokemon->getDisplayName()));
    }

    private function ensurePartyKeepsAPokemon(): void
    {
        throw_if($this->pokemon->in_party && $this->owner->pokemon()->inParty()->count() <= 1, PartyCannotBeEmptyException::class);
    }
}
