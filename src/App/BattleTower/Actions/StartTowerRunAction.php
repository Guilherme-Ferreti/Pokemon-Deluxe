<?php

declare(strict_types=1);

namespace App\BattleTower\Actions;

use App\BattleTower\Exceptions\TowerRunAlreadyActiveException;
use App\BattleTower\Queries\ActiveTowerRunQuery;
use App\Pokemon\Exceptions\PokemonOnTradeHoldException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Shared\Enums\TowerRunStatus;
use Shared\Models\Pokemon;
use Shared\Models\TowerRun;
use Shared\Models\User;
use Shared\ValueObjects\TowerTeam;
use Shared\ValueObjects\TowerTeamMember;

final class StartTowerRunAction
{
    private User $user;

    /** @var list<string> */
    private array $pokemonIds;

    /** @var EloquentCollection<int, Pokemon> */
    private EloquentCollection $teamPokemon;

    /**
     * @param  list<string>  $pokemonIds
     */
    public function handle(User $user, array $pokemonIds): TowerRun
    {
        $this->user       = $user;
        $this->pokemonIds = $pokemonIds;

        $this->ensureTeamHasSixDistinctPokemon();

        return DB::transaction(function (): TowerRun {
            User::query()->whereKey($this->user->id)->lockForUpdate()->firstOrFail();

            $this->ensureNoRunIsActive();

            $this->loadTeamPokemon();

            $this->ensurePlayerOwnsEveryPokemon();

            $this->ensureNoPokemonIsOnTradeHold();

            return TowerRun::query()->create([
                'user_id'              => $this->user->id,
                'status'               => TowerRunStatus::ACTIVE,
                'floor'                => 1,
                'team'                 => new TowerTeam(array_values($this->teamPokemon->map(TowerTeamMember::fromPokemon(...))->all())),
                'battle_points_earned' => 0,
            ]);
        });
    }

    private function ensureTeamHasSixDistinctPokemon(): void
    {
        $teamSize = (int) config('game.battle_tower.player_team_size');

        throw_if(count($this->pokemonIds) !== $teamSize, InvalidArgumentException::class, "A Tower team needs exactly {$teamSize} Pokémon.");
        throw_if(count(array_unique($this->pokemonIds)) !== $teamSize, InvalidArgumentException::class, 'A Tower team cannot hold the same Pokémon twice.');
    }

    private function ensureNoRunIsActive(): void
    {
        throw_if(new ActiveTowerRunQuery()->handle($this->user)->exists(), TowerRunAlreadyActiveException::class);
    }

    private function loadTeamPokemon(): void
    {
        $pokemonIds = $this->pokemonIds;

        $this->teamPokemon = $this->user->pokemon()
            ->with('species', 'activeMoves')
            ->whereKey($pokemonIds)
            ->get()
            ->sortBy(fn (Pokemon $pokemon) => array_search($pokemon->id, $pokemonIds, true))
            ->values();
    }

    private function ensureNoPokemonIsOnTradeHold(): void
    {
        $heldPokemon = $this->teamPokemon->first(fn (Pokemon $pokemon) => $pokemon->is_on_trade_hold);

        throw_if($heldPokemon !== null, fn () => new PokemonOnTradeHoldException($heldPokemon->getDisplayName()));
    }

    private function ensurePlayerOwnsEveryPokemon(): void
    {
        throw_if($this->teamPokemon->count() !== count($this->pokemonIds), InvalidArgumentException::class, 'Every Tower team member must belong to the player.');
    }
}
