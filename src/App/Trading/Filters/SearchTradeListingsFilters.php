<?php

declare(strict_types=1);

namespace App\Trading\Filters;

use Illuminate\Http\Request;
use Shared\Enums\PokemonType;
use Shared\Interfaces\Filter;
use Shared\ValueObjects\FilterOption;

final class SearchTradeListingsFilters implements Filter
{
    private const int THRESHOLD_STEP = 10;

    public function __construct(
        public ?string $search,

        /** @var list<PokemonType> */
        public array $types,

        public bool $isShiny,

        public ?int $minBoost,

        public ?int $minLevel,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $search = $request->string('search')->trim()->value();

        return new self(...[
            'search'   => $search === '' ? null : $search,
            'types'    => $request->collect('types')->toUniqueEnums(PokemonType::class)->take(2)->values()->all(),
            'isShiny'  => $request->boolean('isShiny'),
            'minBoost' => self::threshold($request, 'minBoost', (int) config('game.pokemon.max_boost')),
            'minLevel' => self::threshold($request, 'minLevel', (int) config('game.pokemon.max_level')),
        ]);
    }

    /**
     * @return array<string, list<FilterOption>>
     */
    public static function filterOptions(): array
    {
        return [
            'types'    => FilterOption::listFromEnum(PokemonType::class),
            'minBoost' => array_map(
                fn (int $boost) => new FilterOption("+{$boost} or more", $boost),
                range(self::THRESHOLD_STEP, (int) config('game.pokemon.max_boost'), self::THRESHOLD_STEP),
            ),
            'minLevel' => array_map(
                fn (int $level) => new FilterOption("Lv {$level} or more", $level),
                range(self::THRESHOLD_STEP, (int) config('game.pokemon.max_level'), self::THRESHOLD_STEP),
            ),
        ];
    }

    private static function threshold(Request $request, string $key, int $max): ?int
    {
        $value = $request->integer($key);

        return $value < 1 ? null : min($value, $max);
    }
}
