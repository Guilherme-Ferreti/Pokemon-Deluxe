<?php

declare(strict_types=1);

namespace App\Trainers\Http\Web\PageProps;

use App\Trainers\Mechanics\TrainerPayoutCalculator;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Shared\Enums\PokemonType;
use Shared\Enums\TrainerCategory;
use Shared\Enums\TrainerRole;
use Shared\Models\Trainer;
use Shared\Models\TrainerPokemon;

/**
 * @phpstan-type TrainerTeamMemberProp array{id: string, name: string, portrait: string|null, level: int, types: list<PokemonType>, isShiny: bool}
 * @phpstan-type TrainerProp array{id: string, name: string, trainerClass: string, fullName: string, sprite: string|null, category: TrainerCategory|null, teamSize: int, lowestLevel: int, highestLevel: int, types: list<PokemonType>, hasShiny: bool, payout: int, estimatedPayout: int, team: list<TrainerTeamMemberProp>}
 */
final class TrainersIndexPageProps implements ProvidesInertiaProperties
{
    /**
     * @return array<string, mixed>
     */
    public function toInertiaProperties(RenderContext $context): array
    {
        return [
            'trainers'           => $this->getTrainersProp(...),
            'isBattleInProgress' => fn () => currentUser()->battles()->ongoing()->exists(),
        ];
    }

    /**
     * @return list<TrainerProp>
     */
    private function getTrainersProp(): array
    {
        $partyAverageLevel = $this->partyAverageLevel();

        $trainers = Trainer::query()
            ->where('role', TrainerRole::TRAINER)
            ->with('team.species:id,name,types,portraits')
            ->get()
            ->map(fn (Trainer $trainer) => $this->toTrainerProp($trainer, $partyAverageLevel))
            ->sortBy([['lowestLevel', 'asc'], ['highestLevel', 'asc'], ['name', 'asc']])
            ->values()
            ->all();

        return array_values($trainers);
    }

    /**
     * @return TrainerProp
     */
    private function toTrainerProp(Trainer $trainer, ?float $partyAverageLevel): array
    {
        $levels = $trainer->team->pluck('level');

        return [
            'id'              => $trainer->id,
            'name'            => $trainer->name,
            'trainerClass'    => $trainer->trainer_class,
            'fullName'        => "{$trainer->trainer_class} {$trainer->name}",
            'sprite'          => $trainer->sprite,
            'category'        => $trainer->category,
            'teamSize'        => $trainer->team->count(),
            'lowestLevel'     => (int) $levels->min(),
            'highestLevel'    => (int) $levels->max(),
            'types'           => $this->typesUsed($trainer),
            'hasShiny'        => $trainer->team->contains(fn (TrainerPokemon $member) => $member->is_shiny),
            'payout'          => $trainer->payout,
            'estimatedPayout' => $partyAverageLevel === null
                ? $trainer->payout
                : new TrainerPayoutCalculator()->payout($trainer->payout, (float) $levels->avg(), $partyAverageLevel),
            'team' => array_values($trainer->team->map($this->toTeamMemberProp(...))->all()),
        ];
    }

    /**
     * @return list<PokemonType>
     */
    private function typesUsed(Trainer $trainer): array
    {
        $types = [];

        foreach ($trainer->team as $member) {
            foreach ($member->species->types as $type) {
                $types[$type->value] = $type;
            }
        }

        return array_values($types);
    }

    /**
     * @return TrainerTeamMemberProp
     */
    private function toTeamMemberProp(TrainerPokemon $member): array
    {
        return [
            'id'       => $member->id,
            'name'     => $member->species->getDisplayName($member->is_shiny),
            'portrait' => $member->species->getDisplayPortrait($member->is_shiny),
            'level'    => $member->level,
            'types'    => array_values($member->species->types->all()),
            'isShiny'  => $member->is_shiny,
        ];
    }

    private function partyAverageLevel(): ?float
    {
        $partyLevels = currentUser()->pokemon()->inPartyOrder()->pluck('level');

        return $partyLevels->isEmpty() ? null : (float) $partyLevels->avg();
    }
}
