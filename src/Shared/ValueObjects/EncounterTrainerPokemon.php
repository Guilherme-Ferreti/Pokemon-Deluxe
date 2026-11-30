<?php

declare(strict_types=1);

namespace Shared\ValueObjects;

use InvalidArgumentException;
use Shared\Enums\PokemonGender;
use Shared\Interfaces\ValueObject;

/**
 * @phpstan-type EncounterTrainerPokemonArray array{species_id: string, level: int, is_shiny: bool, gender: string}
 */
final readonly class EncounterTrainerPokemon implements ValueObject
{
    public function __construct(
        public string $speciesId,
        public int $level,
        public bool $isShiny,
        public PokemonGender $gender,
    ) {
        throw_if($level < 1, InvalidArgumentException::class, "The level must be at least 1, [{$level}] given.");
    }

    /**
     * @param  EncounterTrainerPokemonArray  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            speciesId: $data['species_id'],
            level: $data['level'],
            isShiny: $data['is_shiny'],
            gender: PokemonGender::from($data['gender']),
        );
    }

    /**
     * @return EncounterTrainerPokemonArray
     */
    public function toArray(): array
    {
        return [
            'species_id' => $this->speciesId,
            'level'      => $this->level,
            'is_shiny'   => $this->isShiny,
            'gender'     => $this->gender->value,
        ];
    }

    public function equals(ValueObject $other): bool
    {
        return $other instanceof self && $this->toArray() === $other->toArray();
    }
}
