<?php

declare(strict_types=1);

namespace App\Trainers\Http\Web\PageProps;

use App\Trainers\Queries\BadgesQuery;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Shared\Enums\PokemonGender;
use Shared\Enums\PokemonType;
use Shared\Enums\Region;
use Shared\Enums\TrainerRole;
use Shared\Models\Pokemon;
use Shared\Models\Trainer;
use Shared\Models\TrainerPokemon;
use Shared\Models\TrainerVictory;

/**
 * @phpstan-type GymTeamMemberProp array{id: string, name: string, portrait: string|null, level: int, isShiny: bool}
 * @phpstan-type GymProp array{id: string, name: string, fullName: string, sprite: string|null, badgeName: string|null, gymType: PokemonType|null, position: int, payout: int, teamSize: int, team: list<GymTeamMemberProp>, isWon: bool}
 * @phpstan-type EliteFourMemberProp array{id: string, name: string, fullName: string, sprite: string|null, role: TrainerRole, position: int}
 * @phpstan-type RegionProp array{value: Region, label: string}
 * @phpstan-type PartyPokemonProp array{id: string, name: string, gender: PokemonGender, portrait: string|null, level: int, isShiny: bool}
 */
final readonly class GymsIndexPageProps implements ProvidesInertiaProperties
{
    public function __construct(private Region $region) {}

    /**
     * @return array<string, mixed>
     */
    public function toInertiaProperties(RenderContext $context): array
    {
        return [
            'region'             => $this->region,
            'regions'            => $this->getRegionsProp(),
            'gyms'               => $this->getGymsProp(...),
            'badgeCount'         => fn () => new BadgesQuery()->handle(currentUser(), $this->region)->count(),
            'eliteFour'          => $this->getEliteFourProp(...),
            'party'              => $this->getPartyProp(...),
            'isBattleInProgress' => fn () => currentUser()->battles()->ongoing()->exists(),
        ];
    }

    /**
     * @return list<RegionProp>
     */
    private function getRegionsProp(): array
    {
        return array_map(fn (Region $region) => ['value' => $region, 'label' => $region->label()], Region::cases());
    }

    /**
     * @return list<GymProp>
     */
    private function getGymsProp(): array
    {
        $wonLeaderIds = new BadgesQuery()->handle(currentUser(), $this->region)->pluck('trainer_id')->all();

        return array_values($this->regionTrainers([TrainerRole::GYM_LEADER])
            ->load('team.species:id,name,portraits')
            ->map(fn (Trainer $leader) => [
                'id'        => $leader->id,
                'name'      => $leader->name,
                'fullName'  => "{$leader->trainer_class} {$leader->name}",
                'sprite'    => $leader->sprite,
                'badgeName' => $leader->badge_name,
                'gymType'   => $leader->gym_type,
                'position'  => $leader->position,
                'payout'    => $leader->payout,
                'teamSize'  => $leader->team->count(),
                'team'      => array_values($leader->team->map($this->toTeamMemberProp(...))->all()),
                'isWon'     => in_array($leader->id, $wonLeaderIds, true),
            ])
            ->all());
    }

    /**
     * @return array{members: list<EliteFourMemberProp>, isChampionBeaten: bool, championPrize: int, run: array{stage: int}|null, activeRunRegion: Region|null}
     */
    private function getEliteFourProp(): array
    {
        $members = $this->regionTrainers([TrainerRole::ELITE_FOUR, TrainerRole::CHAMPION])
            ->sortBy(fn (Trainer $trainer) => [$trainer->role === TrainerRole::CHAMPION, $trainer->position])
            ->values();

        $champion  = $members->firstWhere('role', TrainerRole::CHAMPION);
        $activeRun = currentUser()->eliteFourRuns()->active()->first();

        return [
            'members' => array_values($members->map(fn (Trainer $trainer) => [
                'id'       => $trainer->id,
                'name'     => $trainer->name,
                'fullName' => "{$trainer->trainer_class} {$trainer->name}",
                'sprite'   => $trainer->sprite,
                'role'     => $trainer->role,
                'position' => $trainer->position,
            ])->all()),
            'isChampionBeaten' => $champion !== null && TrainerVictory::query()
                ->whereBelongsTo(currentUser())
                ->whereBelongsTo($champion)
                ->exists(),
            'championPrize'   => (int) config('game.trainers.champion_prize'),
            'run'             => $activeRun?->region === $this->region ? ['stage' => $activeRun->stage] : null,
            'activeRunRegion' => $activeRun?->region,
        ];
    }

    /**
     * @return list<PartyPokemonProp>
     */
    private function getPartyProp(): array
    {
        return array_values(currentUser()
            ->pokemon()
            ->inPartyOrder()
            ->with('species:id,name,portraits')
            ->get()
            ->map(fn (Pokemon $pokemon) => [
                'id'       => $pokemon->id,
                'name'     => $pokemon->getDisplayName(),
                'gender'   => $pokemon->gender,
                'portrait' => $pokemon->getDisplayPortrait(),
                'level'    => $pokemon->level,
                'isShiny'  => $pokemon->is_shiny,
            ])
            ->all());
    }

    /**
     * @param  list<TrainerRole>  $roles
     * @return EloquentCollection<int, Trainer>
     */
    private function regionTrainers(array $roles): EloquentCollection
    {
        return Trainer::query()
            ->where('region', $this->region)
            ->whereIn('role', $roles)
            ->orderBy('position')
            ->get();
    }

    /**
     * @return GymTeamMemberProp
     */
    private function toTeamMemberProp(TrainerPokemon $member): array
    {
        return [
            'id'       => $member->id,
            'name'     => $member->species->getDisplayName($member->is_shiny),
            'portrait' => $member->species->getDisplayPortrait($member->is_shiny),
            'level'    => $member->level,
            'isShiny'  => $member->is_shiny,
        ];
    }
}
