<?php

declare(strict_types=1);

namespace App\Trading\Actions;

use App\BattleTower\Queries\ActiveTowerRunQuery;
use App\Economy\Actions\SpendMoneyAction;
use App\Pokemon\Exceptions\PartyCannotBeEmptyException;
use App\Trading\Enums\UntradeableReason;
use App\Trading\Exceptions\PokemonNotTradeableException;
use App\Trading\Mechanics\TradeabilityChecker;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Shared\Enums\ListingStatus;
use Shared\Models\Battle;
use Shared\Models\Pokemon;
use Shared\Models\TowerRun;
use Shared\Models\TradeListing;
use Shared\Models\User;

final class CreateListingAction
{
    private User $user;

    private Pokemon $pokemon;

    private ?string $lookingFor = null;

    private ?Battle $ongoingBattle = null;

    private ?TowerRun $activeTowerRun = null;

    public function handle(User $user, Pokemon $pokemon, ?string $lookingFor): TradeListing
    {
        $this->user       = $user;
        $this->pokemon    = $pokemon;
        $this->lookingFor = $lookingFor === null || mb_trim($lookingFor) === '' ? null : mb_trim($lookingFor);

        $this->ensureLookingForFits();

        return DB::transaction(function (): TradeListing {
            $this->lockUser();

            $this->pokemon->refresh();

            $this->loadOngoingBattle();
            $this->loadActiveTowerRun();

            $this->ensurePokemonBelongsToUser();
            $this->ensurePokemonIsTradeable();
            $this->ensurePartyKeepsAPokemon();

            $fee = (int) config('game.trading.listing_fee');

            new SpendMoneyAction()->handle($this->user, $fee);

            $this->putPokemonOnHold();

            return TradeListing::query()->create([
                'user_id'     => $this->user->id,
                'pokemon_id'  => $this->pokemon->id,
                'looking_for' => $this->lookingFor,
                'status'      => ListingStatus::OPEN,
                'fee'         => $fee,
                'expires_at'  => now()->addDays((int) config('game.trading.listing_days')),
            ]);
        });
    }

    private function lockUser(): void
    {
        $this->user = User::query()->whereKey($this->user->id)->lockForUpdate()->firstOrFail();
    }

    private function loadOngoingBattle(): void
    {
        $this->ongoingBattle = $this->user->battles()->ongoing()->first();
    }

    private function loadActiveTowerRun(): void
    {
        $this->activeTowerRun = new ActiveTowerRunQuery()->handle($this->user)->first();
    }

    private function ensureLookingForFits(): void
    {
        $maxLength = (int) config('game.trading.looking_for_max_length');

        throw_if($this->lookingFor !== null && mb_strlen($this->lookingFor) > $maxLength, InvalidArgumentException::class, "The looking-for text must be at most {$maxLength} characters.");
    }

    private function ensurePokemonBelongsToUser(): void
    {
        throw_if($this->pokemon->user_id !== $this->user->id, InvalidArgumentException::class, "Pokémon [{$this->pokemon->id}] does not belong to the player.");
    }

    private function ensurePokemonIsTradeable(): void
    {
        $reason = new TradeabilityChecker()->check($this->pokemon, $this->ongoingBattle, $this->activeTowerRun);

        throw_if($reason instanceof UntradeableReason, fn () => new PokemonNotTradeableException($this->pokemon->getDisplayName(), $reason));
    }

    private function ensurePartyKeepsAPokemon(): void
    {
        throw_if($this->pokemon->in_party && $this->user->pokemon()->inParty()->count() <= 1, PartyCannotBeEmptyException::class);
    }

    private function putPokemonOnHold(): void
    {
        $partyPosition = $this->pokemon->party_position;

        $this->pokemon->update(['in_party' => false, 'party_position' => null, 'is_on_trade_hold' => true]);

        if ($partyPosition !== null) {
            $this->user->pokemon()->inParty()->where('party_position', '>', $partyPosition)->decrement('party_position');
        }
    }
}
