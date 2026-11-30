<?php

declare(strict_types=1);

namespace App\Pokemon\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Shared\Enums\Area;
use Shared\Enums\CatchSource;
use Shared\Enums\PokemonType;

final readonly class PokemonCaught implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /**
     * @param  list<PokemonType>  $types
     */
    public function __construct(
        public string $pokemonId,
        public string $userId,
        public CatchSource $source,
        public string $speciesId,
        public array $types,
        public ?Area $area,
        public int $level,
        public bool $isShiny,
        public bool $isLegendary,
    ) {}
}
