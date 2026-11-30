<?php

declare(strict_types=1);

namespace Shared\Helpers;

use Shared\Enums\PokemonGender;
use Shared\Enums\PokemonType;
use Shared\Models\Move;
use Shared\Models\Pokemon;

/**
 * @phpstan-type PokemonDetailsMoveProp array{id: string, name: string, type: PokemonType, power: int|null, isZMove: bool, isDynamaxMove: bool}
 * @phpstan-type PokemonDetailsProp array{id: string, name: string, frontSprite: string|null, gender: PokemonGender, types: list<PokemonType>, isShiny: bool, level: int, boost: int, stats: array{hp: int, attack: float, damageTaken: float}, activeMoves: list<PokemonDetailsMoveProp>, knownMoves: list<PokemonDetailsMoveProp>, pokeball: array{name: string, sprite: string|null}, originalTrainerName: string|null}
 */
final class PokemonDetailsHelper
{
    public const array RELATIONS = ['species', 'pokeball', 'originalUser:id,name', 'knownMoves'];

    /**
     * @return PokemonDetailsProp
     */
    public static function toProp(Pokemon $pokemon): array
    {
        $pokemon->loadMissing(self::RELATIONS);

        $stats = $pokemon->getStats();

        return [
            'id'          => $pokemon->id,
            'name'        => $pokemon->getDisplayName(),
            'frontSprite' => $pokemon->getDisplayFrontSprite(),
            'gender'      => $pokemon->gender,
            'types'       => array_values($pokemon->species->types->all()),
            'isShiny'     => $pokemon->is_shiny,
            'level'       => $pokemon->level,
            'boost'       => $pokemon->boost,
            'stats'       => [
                'hp'          => $stats->hp,
                'attack'      => round($stats->attack, 2),
                'damageTaken' => round($stats->defense, 2),
            ],
            'activeMoves' => array_values($pokemon->knownMoves
                ->filter(fn (Move $move) => self::slotOf($move) !== null)
                ->sortBy(fn (Move $move) => self::slotOf($move))
                ->map(self::toMoveProp(...))
                ->all()),
            'knownMoves' => array_values($pokemon->knownMoves
                ->sortBy('name')
                ->map(self::toMoveProp(...))
                ->all()),
            'pokeball' => [
                'name'   => $pokemon->pokeball->name,
                'sprite' => $pokemon->pokeball->sprite,
            ],
            'originalTrainerName' => $pokemon->originalUser?->name,
        ];
    }

    /**
     * @return PokemonDetailsMoveProp
     */
    public static function toMoveProp(Move $move): array
    {
        return [
            'id'            => $move->id,
            'name'          => $move->name,
            'type'          => $move->type,
            'power'         => $move->power,
            'isZMove'       => $move->is_z_move,
            'isDynamaxMove' => $move->is_dynamax_move,
        ];
    }

    public static function slotOf(Move $move): ?int
    {
        $slot = $move->getRelationValue('pivot')?->slot;

        return $slot === null ? null : (int) $slot;
    }
}
