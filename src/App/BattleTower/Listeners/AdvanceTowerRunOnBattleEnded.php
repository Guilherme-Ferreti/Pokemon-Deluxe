<?php

declare(strict_types=1);

namespace App\BattleTower\Listeners;

use App\Battle\Events\BattleEnded;
use App\BattleTower\Actions\EndTowerRunAction;
use App\BattleTower\Mechanics\TowerFloorCalculator;
use Illuminate\Support\Facades\DB;
use Shared\Enums\BattleType;
use Shared\Models\Battle;
use Shared\Models\TowerRun;
use Shared\ValueObjects\BattleState;
use Shared\ValueObjects\TowerTeam;
use Shared\ValueObjects\TowerTeamMember;

final class AdvanceTowerRunOnBattleEnded
{
    public function handle(BattleEnded $event): void
    {
        if ($event->type !== BattleType::BATTLE_TOWER) {
            return;
        }

        DB::transaction(function () use ($event): void {
            $run = TowerRun::query()->with('user')->where('battle_id', $event->battleId)->active()->lockForUpdate()->first();

            if ($run === null) {
                return;
            }

            $state = Battle::query()->findOrFail($event->battleId)->state;

            $run->team = $this->withExperienceSaved($run->team, $state);

            if (! $event->isWin) {
                new EndTowerRunAction()->handle($run);

                return;
            }

            $this->climbOneFloor($run, $state);

            if ($run->floor > (int) config('game.battle_tower.top_floor')) {
                new EndTowerRunAction()->handle($run);
            }
        });
    }

    private function withExperienceSaved(TowerTeam $team, BattleState $state): TowerTeam
    {
        $earnedByPokemonId = [];

        foreach ($state->experienceGains as $gain) {
            $pokemonId = $state->playerSide->combatants[$gain->combatantIndex]->pokemonId;

            if ($pokemonId !== null) {
                $earnedByPokemonId[$pokemonId] = ($earnedByPokemonId[$pokemonId] ?? 0) + $gain->earnedExperience;
            }
        }

        return $team->mapMembers(fn (TowerTeamMember $member) => $member->withExperienceSaved($earnedByPokemonId[$member->pokemonId] ?? 0));
    }

    private function climbOneFloor(TowerRun $run, BattleState $state): void
    {
        $calculator = new TowerFloorCalculator;
        $floor      = $run->floor;

        $hpByPokemonId = [];

        foreach ($state->playerSide->combatants as $combatant) {
            if ($combatant->pokemonId !== null) {
                $hpByPokemonId[$combatant->pokemonId] = $combatant->currentHp;
            }
        }

        $team = $run->team->mapMembers(fn (TowerTeamMember $member) => $member->withCurrentHp($hpByPokemonId[$member->pokemonId] ?? $member->currentHp));

        $run->update([
            'team'                 => $calculator->isCheckpoint($floor) ? $team->healed() : $team,
            'floor'                => $floor + 1,
            'battle_points_earned' => $run->battle_points_earned + $calculator->battlePoints($floor),
        ]);
    }
}
