<?php

declare(strict_types=1);

namespace App\Exploration\Actions;

use App\Battle\Exceptions\BattleAlreadyInProgressException;
use App\Exploration\Mechanics\EncounterRoller;
use App\Exploration\Queries\AreaSpeciesQuery;
use App\Exploration\Support\LockKeys;
use App\Exploration\ValueObjects\RolledTrainer;
use App\Pokemon\ValueObjects\NewPokemon;
use App\Trainers\Mechanics\TrainerPayoutCalculator;
use Illuminate\Support\Facades\Cache;
use Shared\Enums\Area;
use Shared\Enums\EncounterKind;
use Shared\Models\Encounter;
use Shared\Models\User;
use Shared\ValueObjects\EncounterTrainerPokemon;
use Shared\ValueObjects\EncounterTrainerTeam;

final class ExploreAction
{
    private User $user;

    private Area $area;

    public function handle(User $user, Area $area): Encounter
    {
        $this->user = $user;
        $this->area = $area;

        return Cache::withoutOverlapping(
            key: LockKeys::encounter($user->id),
            callback: fn () => $this->explore(),
        );
    }

    private function explore(): Encounter
    {
        $this->ensureNoBattleIsOngoing();

        $encounterRoller = new EncounterRoller;
        $areaSpecies     = new AreaSpeciesQuery()->handle($this->area)->get();

        $attributes = $encounterRoller->rollsTrainer()
            ? $this->trainerAttributes($encounterRoller->rollTrainer($areaSpecies, $this->generatedTrainerClasses(), $this->generatedTrainerNames()))
            : $this->wildPokemonAttributes($encounterRoller->roll($areaSpecies));

        return Encounter::query()->updateOrCreate(
            ['user_id' => $this->user->id],
            ['area' => $this->area, ...$attributes],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function wildPokemonAttributes(NewPokemon $wildPokemon): array
    {
        return [
            'kind'          => EncounterKind::POKEMON,
            'species_id'    => $wildPokemon->species->id,
            'level'         => $wildPokemon->level,
            'is_shiny'      => $wildPokemon->isShiny,
            'gender'        => $wildPokemon->gender,
            'trainer_name'  => null,
            'trainer_class' => null,
            'trainer_team'  => null,
            'payout'        => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function trainerAttributes(RolledTrainer $trainer): array
    {
        $team = new EncounterTrainerTeam(array_map(
            fn (NewPokemon $pokemon) => new EncounterTrainerPokemon(
                speciesId: $pokemon->species->id,
                level: $pokemon->level,
                isShiny: $pokemon->isShiny,
                gender: $pokemon->gender,
            ),
            $trainer->team,
        ));

        return [
            'kind'          => EncounterKind::TRAINER,
            'species_id'    => null,
            'level'         => null,
            'is_shiny'      => false,
            'gender'        => null,
            'trainer_name'  => $trainer->name,
            'trainer_class' => $trainer->trainerClass,
            'trainer_team'  => $team,
            'payout'        => new TrainerPayoutCalculator()->fullExplorePayout($team->averageLevel()),
        ];
    }

    /**
     * @return list<string>
     */
    private function generatedTrainerClasses(): array
    {
        /** @var list<string> */
        return config('trainers.generated_classes');
    }

    /**
     * @return list<string>
     */
    private function generatedTrainerNames(): array
    {
        /** @var list<string> */
        return config('trainers.generated_names');
    }

    private function ensureNoBattleIsOngoing(): void
    {
        throw_if($this->user->battles()->ongoing()->exists(), BattleAlreadyInProgressException::class);
    }
}
