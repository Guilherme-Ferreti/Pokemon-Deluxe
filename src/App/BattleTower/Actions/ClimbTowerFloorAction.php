<?php

declare(strict_types=1);

namespace App\BattleTower\Actions;

use App\Battle\Actions\StartTrainerBattleAction;
use App\BattleTower\Exceptions\TowerRunNotActiveException;
use App\BattleTower\Mechanics\TowerFloorCalculator;
use App\BattleTower\Mechanics\TowerOpponentRoller;
use App\Trainers\Mechanics\TrainerTeamRoller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use LogicException;
use Shared\Enums\BattleType;
use Shared\Enums\TowerRunStatus;
use Shared\Models\Battle;
use Shared\Models\Species;
use Shared\Models\TowerRun;

final class ClimbTowerFloorAction
{
    private TowerRun $run;

    public function handle(TowerRun $run): Battle
    {
        return DB::transaction(function () use ($run): Battle {
            $this->run = TowerRun::query()->with('user')->whereKey($run->id)->lockForUpdate()->firstOrFail();

            $this->ensureRunIsActive();
            $this->ensureTeamCanFight();

            $calculator = new TowerFloorCalculator;
            $floor      = $this->run->floor;

            $opponentTeam = new TrainerTeamRoller()->roll(
                species: $this->loadOpponentSpecies($calculator->allowsLegendaries($floor)),
                size: $calculator->teamSize($floor),
                minLevel: $calculator->opponentLevel($floor),
                maxLevel: $calculator->opponentLevel($floor),
                boost: $calculator->opponentBoost($floor),
            );

            /** @var list<string> $trainerNames */
            $trainerNames = config('trainers.generated_names');

            $battle = new StartTrainerBattleAction()->handle(
                user: $this->run->user,
                type: BattleType::BATTLE_TOWER,
                opponentTeam: $opponentTeam,
                trainer: null,
                healsAfter: false,
                trainerName: new TowerOpponentRoller()->rollTrainerName($trainerNames),
                payout: 0,
                playerCombatants: $this->run->team->toCombatants(),
            );

            $this->run->update(['battle_id' => $battle->id]);

            return $battle;
        });
    }

    private function ensureRunIsActive(): void
    {
        throw_if($this->run->status !== TowerRunStatus::ACTIVE, TowerRunNotActiveException::class);
    }

    private function ensureTeamCanFight(): void
    {
        throw_if($this->run->team->firstAliveIndex() === null, LogicException::class, 'An active Tower run must have a Pokémon with HP left.');
    }

    /**
     * @return EloquentCollection<int, Species>
     */
    private function loadOpponentSpecies(bool $allowsLegendaries): EloquentCollection
    {
        return Species::query()
            ->whereNotNull('wild_min_level')
            ->whereHas('baseMoves')
            ->when(! $allowsLegendaries, fn (Builder $query) => $query->where('is_legendary', false)->where('is_mythical', false))
            ->with('baseMoves')
            ->get();
    }
}
