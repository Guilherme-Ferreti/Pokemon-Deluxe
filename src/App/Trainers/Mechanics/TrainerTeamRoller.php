<?php

declare(strict_types=1);

namespace App\Trainers\Mechanics;

use App\Battle\ValueObjects\OpponentPokemon;
use App\Pokemon\ValueObjects\NewPokemon;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Shared\Helpers\RandomHelper;
use Shared\Models\Species;

final class TrainerTeamRoller
{
    /**
     * @param  Collection<int, Species>  $species
     * @return list<OpponentPokemon>
     *
     * @throws InvalidArgumentException
     */
    public function roll(Collection $species, int $size, int $minLevel, int $maxLevel, int $boost = 0): array
    {
        $candidates = array_values($species->all());

        throw_if($candidates === [], InvalidArgumentException::class, 'A trainer team needs at least one species to pick from.');
        throw_if($size < 1, InvalidArgumentException::class, "A trainer team must have at least one Pokémon, [{$size}] given.");
        throw_if($minLevel < 1 || $minLevel > $maxLevel, InvalidArgumentException::class, "The level range [{$minLevel}, {$maxLevel}] is not valid.");

        return array_map(fn () => $this->rollMember($candidates, $minLevel, $maxLevel, $boost), range(1, $size));
    }

    /**
     * @param  non-empty-list<Species>  $candidates
     */
    private function rollMember(array $candidates, int $minLevel, int $maxLevel, int $boost): OpponentPokemon
    {
        $species = RandomHelper::pick($candidates);

        return new OpponentPokemon(
            pokemon: new NewPokemon(
                species: $species,
                level: RandomHelper::integer($minLevel, $maxLevel),
                isShiny: RandomHelper::chance((float) config('game.pokemon.shiny_chance')),
                gender: $species->getRandomGender(),
            ),
            boost: $boost,
            moveIds: array_values($species->baseMoves->take((int) config('game.pokemon.max_active_moves'))->modelKeys()),
        );
    }
}
