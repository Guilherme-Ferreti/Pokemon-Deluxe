<?php

declare(strict_types=1);

namespace App\Trainers\Actions;

use App\Battle\Actions\StartTrainerBattleAction;
use App\Trainers\Exceptions\GymPokemonNotInPartyException;
use App\Trainers\Exceptions\GymTeamSizeException;
use App\Trainers\Exceptions\NotAGymLeaderException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use InvalidArgumentException;
use Shared\Enums\BattleType;
use Shared\Enums\TrainerRole;
use Shared\Models\Battle;
use Shared\Models\Trainer;
use Shared\Models\TrainerPokemon;
use Shared\Models\User;

final class ChallengeGymAction
{
    private User $user;

    private Trainer $leader;

    /** @var list<string> */
    private array $pokemonIds;

    /** @var EloquentCollection<int, TrainerPokemon> */
    private EloquentCollection $leaderTeam;

    /**
     * @param  list<string>  $pokemonIds
     */
    public function handle(User $user, Trainer $leader, array $pokemonIds): Battle
    {
        $this->user       = $user;
        $this->leader     = $leader;
        $this->pokemonIds = $pokemonIds;

        $this->ensureTrainerIsAGymLeader();
        $this->ensurePokemonIdsAreDistinct();

        $this->leaderTeam = $this->leader->team()->with('species')->get();

        $this->ensureTeamSizeFitsTheLeader();
        $this->ensurePokemonAreInTheParty();

        return new StartTrainerBattleAction()->handle(
            user: $this->user,
            type: BattleType::GYM,
            opponentTeam: $this->leaderTeam->all(),
            trainer: $this->leader,
            playerPokemonIds: $this->pokemonIds,
        );
    }

    private function ensureTrainerIsAGymLeader(): void
    {
        throw_if($this->leader->role !== TrainerRole::GYM_LEADER, NotAGymLeaderException::class);
    }

    private function ensurePokemonIdsAreDistinct(): void
    {
        throw_if(count(array_unique($this->pokemonIds)) !== count($this->pokemonIds), InvalidArgumentException::class, 'Each Pokémon can only be chosen once.');
    }

    private function ensureTeamSizeFitsTheLeader(): void
    {
        $chosenCount = count($this->pokemonIds);

        throw_if($chosenCount < 1 || $chosenCount > $this->leaderTeam->count(), fn () => new GymTeamSizeException($this->leaderTeam->count()));
    }

    private function ensurePokemonAreInTheParty(): void
    {
        $partyPokemonCount = $this->user->pokemon()->inParty()->whereKey($this->pokemonIds)->count();

        throw_if($partyPokemonCount !== count($this->pokemonIds), GymPokemonNotInPartyException::class);
    }
}
