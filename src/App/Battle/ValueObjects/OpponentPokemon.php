<?php

declare(strict_types=1);

namespace App\Battle\ValueObjects;

use App\Pokemon\ValueObjects\NewPokemon;
use InvalidArgumentException;
use Shared\Interfaces\ValueObject;

final readonly class OpponentPokemon implements ValueObject
{
    /**
     * @param  list<string>  $moveIds
     */
    public function __construct(
        public NewPokemon $pokemon,
        public int $boost,
        public array $moveIds,
    ) {
        $maxBoost       = (int) config('game.pokemon.max_boost');
        $maxActiveMoves = (int) config('game.pokemon.max_active_moves');

        throw_if($boost < 0 || $boost > $maxBoost, InvalidArgumentException::class, "The boost must be between 0 and {$maxBoost}, [{$boost}] given.");

        throw_if(count($moveIds) < 1 || count($moveIds) > $maxActiveMoves, InvalidArgumentException::class, "An opponent Pokémon must have between 1 and {$maxActiveMoves} moves.");
    }

    public function equals(ValueObject $other): bool
    {
        return $other instanceof self
            && $this->pokemon->equals($other->pokemon)
            && $this->boost === $other->boost
            && $this->moveIds === $other->moveIds;
    }
}
