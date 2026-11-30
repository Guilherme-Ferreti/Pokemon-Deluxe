<?php

declare(strict_types=1);

namespace App\BattleTower\Actions;

use App\Pokemon\Actions\AwardExperienceAction;
use Illuminate\Support\Facades\DB;
use LogicException;
use Shared\Enums\TowerRunStatus;
use Shared\Models\Pokemon;
use Shared\Models\TowerRun;
use Shared\Models\User;
use Shared\ValueObjects\TowerTeamMember;

final class EndTowerRunAction
{
    private TowerRun $run;

    public function handle(TowerRun $run): void
    {
        $this->run = $run;

        $this->ensureRunIsActive();

        DB::transaction(function (): void {
            $this->payExperience();
            $this->creditPlayer();

            $this->run->update(['status' => TowerRunStatus::ENDED]);
        });
    }

    private function ensureRunIsActive(): void
    {
        throw_if($this->run->status !== TowerRunStatus::ACTIVE, LogicException::class, 'Only an active Tower run can end.');
    }

    private function payExperience(): void
    {
        $livePokemon = Pokemon::query()->whereBelongsTo($this->run->user)->whereKey($this->run->team->pokemonIds())->get()->keyBy('id');

        $this->run->team = $this->run->team->mapMembers(function (TowerTeamMember $member) use ($livePokemon): TowerTeamMember {
            $pokemon = $livePokemon->get($member->pokemonId);

            if (! $pokemon instanceof Pokemon) {
                return $member;
            }

            $fromLevel = $pokemon->level;

            if ($member->savedExperience > 0) {
                $pokemon = new AwardExperienceAction()->handle($pokemon, $member->savedExperience);
            }

            return $member->withExperiencePaid($fromLevel, $pokemon->level);
        });
    }

    private function creditPlayer(): void
    {
        $user = User::query()->whereKey($this->run->user_id)->lockForUpdate()->firstOrFail();

        $user->battle_points += $this->run->battle_points_earned;
        $user->best_tower_floor = max($user->best_tower_floor, $this->run->floor - 1);
        $user->save();
    }
}
