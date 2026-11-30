<?php

declare(strict_types=1);

namespace App\Exploration\Http\Web\PageProps;

use App\Exploration\Queries\AreaSpeciesQuery;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use LogicException;
use Shared\Enums\Area;
use Shared\Enums\EncounterKind;
use Shared\Enums\PokemonGender;
use Shared\Enums\PokemonType;
use Shared\Models\Encounter;
use Shared\Models\Species;
use Shared\ValueObjects\EncounterTrainerPokemon;

/**
 * @phpstan-type WildEncounterProp array{kind: EncounterKind, sprite: string, name: string, gender: PokemonGender, level: int, types: Collection<int, PokemonType>, isShiny: bool, isLegendary: bool, isMythical: bool}
 * @phpstan-type TrainerEncounterProp array{kind: EncounterKind, name: string, teamSize: int, lowestLevel: int, highestLevel: int, payout: int, team: list<array{name: string, portrait: string|null, isShiny: bool}>}
 */
final readonly class ExploreShowPageProps implements ProvidesInertiaProperties
{
    public function __construct(
        private Area $area,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toInertiaProperties(RenderContext $context): array
    {
        return [
            'area'               => $this->getAreaProp(...),
            'encounter'          => $this->getEncounterProp(...),
            'isBattleInProgress' => fn () => currentUser()->battles()->ongoing()->exists(),
            'areaSpecies'        => Inertia::optional($this->getAreaSpeciesProp(...))->once(),
        ];
    }

    /**
     * @return array{slug: string, label: string, types: array{PokemonType, PokemonType}}
     */
    private function getAreaProp(): array
    {
        return [
            'slug'  => $this->area->value,
            'label' => $this->area->label(),
            'types' => $this->area->types(),
        ];
    }

    /**
     * @return array<int, array{slug: string, name: string, portrait: ?string, types: Collection<int, PokemonType>}>
     */
    private function getAreaSpeciesProp(): array
    {
        return new AreaSpeciesQuery()
            ->handle($this->area)
            ->select('id', 'slug', 'name', 'portraits', 'types')
            ->get()
            ->map(fn (Species $species) => [
                'slug'     => $species->slug,
                'name'     => $species->name,
                'portrait' => $species->portraits->regular,
                'types'    => $species->types,
            ])
            ->values()
            ->all();
    }

    /**
     * @return WildEncounterProp|TrainerEncounterProp|null
     */
    private function getEncounterProp(): ?array
    {
        $encounter = currentUser()->encounter()->where('area', $this->area)->with('species')->first();

        if (! $encounter instanceof Encounter) {
            return null;
        }

        return $encounter->isTrainer() ? $this->toTrainerEncounterProp($encounter) : $this->toWildEncounterProp($encounter);
    }

    /**
     * @return WildEncounterProp
     */
    private function toWildEncounterProp(Encounter $encounter): array
    {
        $species = $encounter->species;
        $gender  = $encounter->gender;

        throw_if(! $species instanceof Species || $gender === null || $encounter->level === null, LogicException::class, 'A wild Pokémon encounter must have a species, a level and a gender.');

        return [
            'kind'        => EncounterKind::POKEMON,
            'sprite'      => $species->getDisplayFrontSprite($gender, $encounter->is_shiny),
            'name'        => $species->getDisplayName($encounter->is_shiny),
            'gender'      => $gender,
            'level'       => $encounter->level,
            'types'       => $species->types,
            'isShiny'     => $encounter->is_shiny,
            'isLegendary' => $species->is_legendary,
            'isMythical'  => $species->is_mythical,
        ];
    }

    /**
     * @return TrainerEncounterProp
     */
    private function toTrainerEncounterProp(Encounter $encounter): array
    {
        $members     = $encounter->trainer_team->members ?? [];
        $speciesById = Species::query()
            ->whereKey(array_map(fn (EncounterTrainerPokemon $member) => $member->speciesId, $members))
            ->get(['id', 'name', 'portraits'])
            ->keyBy('id');
        $levels = array_map(fn (EncounterTrainerPokemon $member) => $member->level, $members);

        return [
            'kind'         => EncounterKind::TRAINER,
            'name'         => $encounter->trainerFullName(),
            'teamSize'     => count($members),
            'lowestLevel'  => $levels === [] ? 0 : min($levels),
            'highestLevel' => $levels === [] ? 0 : max($levels),
            'payout'       => (int) $encounter->payout,
            'team'         => array_map(fn (EncounterTrainerPokemon $member) => [
                'name'     => $speciesById->get($member->speciesId)?->getDisplayName($member->isShiny) ?? '',
                'portrait' => $speciesById->get($member->speciesId)?->getDisplayPortrait($member->isShiny),
                'isShiny'  => $member->isShiny,
            ], $members),
        ];
    }
}
