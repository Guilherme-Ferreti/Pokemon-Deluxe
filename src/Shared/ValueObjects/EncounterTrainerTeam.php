<?php

declare(strict_types=1);

namespace Shared\ValueObjects;

use InvalidArgumentException;
use Shared\Interfaces\ValueObject;

/**
 * @phpstan-import-type EncounterTrainerPokemonArray from EncounterTrainerPokemon
 *
 * @phpstan-type EncounterTrainerTeamArray list<EncounterTrainerPokemonArray>
 */
final readonly class EncounterTrainerTeam implements ValueObject
{
    /**
     * @param  list<EncounterTrainerPokemon>  $members
     */
    public function __construct(public array $members)
    {
        throw_if($members === [], InvalidArgumentException::class, 'A trainer team must have at least one Pokémon.');
    }

    /**
     * @param  EncounterTrainerTeamArray  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(array_map(EncounterTrainerPokemon::fromArray(...), $data));
    }

    /**
     * @return EncounterTrainerTeamArray
     */
    public function toArray(): array
    {
        return array_map(fn (EncounterTrainerPokemon $member): array => $member->toArray(), $this->members);
    }

    public function averageLevel(): float
    {
        return array_sum(array_map(fn (EncounterTrainerPokemon $member) => $member->level, $this->members)) / count($this->members);
    }

    public function equals(ValueObject $other): bool
    {
        return $other instanceof self && $this->toArray() === $other->toArray();
    }
}
