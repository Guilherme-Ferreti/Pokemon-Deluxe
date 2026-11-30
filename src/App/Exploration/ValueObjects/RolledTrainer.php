<?php

declare(strict_types=1);

namespace App\Exploration\ValueObjects;

use App\Pokemon\ValueObjects\NewPokemon;
use InvalidArgumentException;
use Shared\Interfaces\ValueObject;

final readonly class RolledTrainer implements ValueObject
{
    /**
     * @param  list<NewPokemon>  $team
     */
    public function __construct(
        public string $trainerClass,
        public string $name,
        public array $team,
    ) {
        throw_if($team === [], InvalidArgumentException::class, 'A rolled trainer must have at least one Pokémon.');
    }

    public function equals(ValueObject $other): bool
    {
        if (! $other instanceof self || $this->trainerClass !== $other->trainerClass || $this->name !== $other->name || count($this->team) !== count($other->team)) {
            return false;
        }

        return array_all($this->team, fn ($pokemon, $index) => $pokemon->equals($other->team[$index]));
    }
}
