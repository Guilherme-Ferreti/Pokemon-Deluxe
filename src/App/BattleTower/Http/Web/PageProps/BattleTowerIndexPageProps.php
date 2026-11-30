<?php

declare(strict_types=1);

namespace App\BattleTower\Http\Web\PageProps;

use App\BattleTower\Mechanics\TowerFloorCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Shared\Enums\BattleStatus;
use Shared\Enums\PokemonGender;
use Shared\Enums\TowerRunStatus;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\TowerRun;
use Shared\ValueObjects\TowerTeam;
use Shared\ValueObjects\TowerTeamMember;

/**
 * @phpstan-type PickablePokemonProp array{id: string, name: string, gender: PokemonGender, portrait: string|null, level: int, isShiny: bool}
 * @phpstan-type RunTeamMemberProp array{pokemonId: string, name: string, gender: PokemonGender, portrait: string|null, isShiny: bool, level: int, boost: int, currentHp: int, maxHp: int}
 * @phpstan-type ActiveRunProp array{floor: int, floorsClimbed: int, battlePointsEarned: int, previousCheckpoint: int, nextCheckpoint: int, isCheckpointReached: bool, opponentLevel: int, opponentBoost: int, opponentTeamSize: int, isBattleOngoing: bool, team: list<RunTeamMemberProp>}
 * @phpstan-type EndedRunTeamMemberProp array{pokemonId: string, name: string, gender: PokemonGender, portrait: string|null, isShiny: bool, experienceEarned: int, fromLevel: int|null, toLevel: int|null}
 * @phpstan-type EndedRunProp array{floor: int, floorsClimbed: int, battlePointsEarned: int, isNewBest: bool, team: list<EndedRunTeamMemberProp>}
 */
final readonly class BattleTowerIndexPageProps implements ProvidesInertiaProperties
{
    /**
     * @return array<string, mixed>
     */
    public function toInertiaProperties(RenderContext $context): array
    {
        return [
            'bestFloor'     => currentUser()->best_tower_floor,
            'battlePoints'  => currentUser()->battle_points,
            'topFloor'      => (int) config('game.battle_tower.top_floor'),
            'teamSize'      => (int) config('game.battle_tower.player_team_size'),
            'activeRun'     => $this->getActiveRunProp(...),
            'endedRun'      => $this->getEndedRunProp(...),
            'party'         => $this->getPartyProp(...),
            'boxPokemon'    => Inertia::optional(fn () => $this->getBoxPokemonProp($context->request)),
            'boxPickerSize' => (int) config('game.battle_tower.box_picker_size'),
        ];
    }

    /**
     * @return ActiveRunProp|null
     */
    private function getActiveRunProp(): ?array
    {
        $run = $this->activeRun();

        if ($run === null) {
            return null;
        }

        $calculator = new TowerFloorCalculator;
        $species    = $this->loadSpecies($run->team);

        return [
            'floor'               => $run->floor,
            'floorsClimbed'       => $run->floor - 1,
            'battlePointsEarned'  => $run->battle_points_earned,
            'previousCheckpoint'  => $calculator->previousCheckpoint($run->floor),
            'nextCheckpoint'      => $calculator->nextCheckpoint($run->floor),
            'isCheckpointReached' => $run->floor > 1 && $calculator->isCheckpoint($run->floor - 1),
            'opponentLevel'       => $calculator->opponentLevel($run->floor),
            'opponentBoost'       => $calculator->opponentBoost($run->floor),
            'opponentTeamSize'    => $calculator->teamSize($run->floor),
            'isBattleOngoing'     => $run->battle?->status === BattleStatus::ONGOING,
            'team'                => array_map(fn (TowerTeamMember $member) => [
                ...$this->toMemberIdentityProp($member, $species),
                'level'     => $member->level,
                'boost'     => $member->boost,
                'currentHp' => $member->currentHp,
                'maxHp'     => $member->maxHp,
            ], $run->team->members),
        ];
    }

    /**
     * @return EndedRunProp|null
     */
    private function getEndedRunProp(): ?array
    {
        if ($this->activeRun() !== null) {
            return null;
        }

        $run = currentUser()->towerRuns()
            ->where('status', TowerRunStatus::ENDED)
            ->where('updated_at', '>=', now()->subMinutes((int) config('game.battle_tower.run_summary_minutes')))
            ->latest()
            ->first();

        if ($run === null) {
            return null;
        }

        $species       = $this->loadSpecies($run->team);
        $floorsClimbed = $run->floor - 1;

        return [
            'floor'              => $run->floor,
            'floorsClimbed'      => $floorsClimbed,
            'battlePointsEarned' => $run->battle_points_earned,
            'isNewBest'          => $floorsClimbed > 0 && $floorsClimbed > $this->bestFloorBefore($run),
            'team'               => array_map(fn (TowerTeamMember $member) => [
                ...$this->toMemberIdentityProp($member, $species),
                'experienceEarned' => $member->savedExperience,
                'fromLevel'        => $member->paidFromLevel,
                'toLevel'          => $member->paidToLevel,
            ], $run->team->members),
        ];
    }

    /**
     * @return list<PickablePokemonProp>
     */
    private function getPartyProp(): array
    {
        return $this->toPickablePokemonProps(currentUser()->pokemon()->inPartyOrder()->with('species')->get());
    }

    /**
     * @return list<PickablePokemonProp>
     */
    private function getBoxPokemonProp(Request $request): array
    {
        $search = $request->string('boxSearch')->trim()->value();

        return $this->toPickablePokemonProps(currentUser()->pokemon()
            ->inBox()
            ->when($search !== '', fn (Builder $query) => $query->whereRelation('species', 'name', 'like', "%{$search}%"))
            ->with('species')
            ->orderByDesc('level')
            ->orderBy('id')
            ->limit((int) config('game.battle_tower.box_picker_size'))
            ->get());
    }

    private function activeRun(): ?TowerRun
    {
        return once(fn () => currentUser()->towerRuns()->active()->with('battle')->first());
    }

    private function bestFloorBefore(TowerRun $run): int
    {
        $highestFloor = currentUser()->towerRuns()
            ->whereKeyNot($run->id)
            ->where('created_at', '<', $run->created_at)
            ->max('floor');

        return max(0, (int) $highestFloor - 1);
    }

    /**
     * @return EloquentCollection<string, Species>
     */
    private function loadSpecies(TowerTeam $team): EloquentCollection
    {
        $speciesIds = array_map(fn (TowerTeamMember $member) => $member->speciesId, $team->members);

        return Species::query()->whereKey($speciesIds)->get()->keyBy('id');
    }

    /**
     * @param  EloquentCollection<string, Species>  $species
     * @return array{pokemonId: string, name: string, gender: PokemonGender, portrait: string|null, isShiny: bool}
     */
    private function toMemberIdentityProp(TowerTeamMember $member, EloquentCollection $species): array
    {
        $memberSpecies = $species->get($member->speciesId) ?? Species::query()->findOrFail($member->speciesId);

        return [
            'pokemonId' => $member->pokemonId,
            'name'      => $memberSpecies->getDisplayName($member->isShiny),
            'gender'    => $member->gender,
            'portrait'  => $memberSpecies->getDisplayPortrait($member->isShiny),
            'isShiny'   => $member->isShiny,
        ];
    }

    /**
     * @param  EloquentCollection<int, Pokemon>  $pokemon
     * @return list<PickablePokemonProp>
     */
    private function toPickablePokemonProps(EloquentCollection $pokemon): array
    {
        return array_values($pokemon->map(fn (Pokemon $member) => [
            'id'       => $member->id,
            'name'     => $member->getDisplayName(),
            'gender'   => $member->gender,
            'portrait' => $member->getDisplayPortrait(),
            'level'    => $member->level,
            'isShiny'  => $member->is_shiny,
        ])->all());
    }
}
