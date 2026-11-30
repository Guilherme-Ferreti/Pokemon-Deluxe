<?php

declare(strict_types=1);

namespace App\Exploration\Actions;

use App\Battle\Actions\StartTrainerBattleAction;
use App\Battle\Actions\StartWildBattleAction;
use App\Battle\ValueObjects\OpponentPokemon;
use App\Exploration\Exceptions\NoEncounterException;
use App\Exploration\Support\LockKeys;
use App\Pokemon\ValueObjects\NewPokemon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use LogicException;
use Shared\Enums\BattleType;
use Shared\Models\Battle;
use Shared\Models\Encounter;
use Shared\Models\Species;
use Shared\Models\User;
use Shared\ValueObjects\EncounterTrainerPokemon;

final class BattleEncounterAction
{
    private User $user;

    private ?Encounter $encounter = null;

    public function handle(User $user): Battle
    {
        $this->user = $user;

        return Cache::withoutOverlapping(
            key: LockKeys::encounter($user->id),
            callback: fn () => $this->battleEncounter(),
        );
    }

    private function battleEncounter(): Battle
    {
        $this->loadEncounter();

        $this->ensureEncounterExists();

        return DB::transaction(function (): Battle {
            $battle = $this->existingEncounter()->isTrainer() ? $this->startTrainerBattle() : $this->startWildBattle();

            $this->existingEncounter()->delete();

            return $battle;
        });
    }

    private function startWildBattle(): Battle
    {
        return new StartWildBattleAction()->handle(
            user: $this->user,
            wildPokemon: $this->existingEncounter()->toNewPokemon(),
            area: $this->existingEncounter()->area,
        );
    }

    private function startTrainerBattle(): Battle
    {
        $encounter = $this->existingEncounter();

        return new StartTrainerBattleAction()->handle(
            user: $this->user,
            type: BattleType::TRAINER,
            opponentTeam: $this->trainerOpponentTeam(),
            trainer: null,
            trainerName: $encounter->trainerFullName(),
            payout: $encounter->payout,
        );
    }

    /**
     * @return list<OpponentPokemon>
     */
    private function trainerOpponentTeam(): array
    {
        $members = $this->existingEncounter()->trainer_team->members ?? [];

        $speciesById = Species::query()
            ->whereKey(array_map(fn (EncounterTrainerPokemon $member) => $member->speciesId, $members))
            ->with('baseMoves:id')
            ->get()
            ->keyBy('id');

        return array_map(function (EncounterTrainerPokemon $member) use ($speciesById): OpponentPokemon {
            $species = $speciesById->get($member->speciesId) ?? throw new LogicException("Species [{$member->speciesId}] of the trainer encounter does not exist.");

            return new OpponentPokemon(
                pokemon: new NewPokemon(species: $species, level: $member->level, isShiny: $member->isShiny, gender: $member->gender),
                boost: 0,
                moveIds: array_values($species->baseMoves->take((int) config('game.pokemon.max_active_moves'))->modelKeys()),
            );
        }, $members);
    }

    private function loadEncounter(): void
    {
        $this->encounter = $this->user->encounter()->with('species')->first();
    }

    private function ensureEncounterExists(): void
    {
        throw_if(! $this->encounter instanceof Encounter, NoEncounterException::class);
    }

    private function existingEncounter(): Encounter
    {
        return $this->encounter ?? throw new LogicException('The encounter must be checked as existing first.');
    }
}
