<?php

declare(strict_types=1);

namespace Shared\ValueObjects;

use InvalidArgumentException;
use Shared\Enums\PokemonGender;
use Shared\Enums\PokemonType;
use Shared\Interfaces\ValueObject;
use Shared\Models\Move;
use Shared\Models\Pokemon;

/**
 * @phpstan-type TowerTeamMemberArray array{pokemon_id: string, species_id: string, level: int, boost: int, is_shiny: bool, gender: string, types: list<string>, move_ids: list<string>, max_hp: int, current_hp: int, saved_experience: int, paid_from_level: int|null, paid_to_level: int|null}
 */
final readonly class TowerTeamMember implements ValueObject
{
    /**
     * @param  list<PokemonType>  $types
     * @param  list<string>  $moveIds
     */
    public function __construct(
        public string $pokemonId,
        public string $speciesId,
        public int $level,
        public int $boost,
        public bool $isShiny,
        public PokemonGender $gender,
        public array $types,
        public array $moveIds,
        public int $maxHp,
        public int $currentHp,
        public int $savedExperience,
        public ?int $paidFromLevel = null,
        public ?int $paidToLevel = null,
    ) {
        throw_if($maxHp < 1, InvalidArgumentException::class, "The max HP must be at least 1, [{$maxHp}] given.");
        throw_if($currentHp < 0 || $currentHp > $maxHp, InvalidArgumentException::class, "The current HP must be between 0 and {$maxHp}, [{$currentHp}] given.");
        throw_if($savedExperience < 0, InvalidArgumentException::class, "The saved XP cannot be negative, [{$savedExperience}] given.");
    }

    public static function fromPokemon(Pokemon $pokemon): self
    {
        $maxHp = $pokemon->getStats()->hp;

        return new self(
            pokemonId: $pokemon->id,
            speciesId: $pokemon->species_id,
            level: $pokemon->level,
            boost: $pokemon->boost,
            isShiny: $pokemon->is_shiny,
            gender: $pokemon->gender,
            types: array_values($pokemon->species->types->all()),
            moveIds: array_values($pokemon->activeMoves->map(fn (Move $move) => $move->id)->all()),
            maxHp: $maxHp,
            currentHp: $maxHp,
            savedExperience: 0,
        );
    }

    /**
     * @param  TowerTeamMemberArray  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            pokemonId: $data['pokemon_id'],
            speciesId: $data['species_id'],
            level: $data['level'],
            boost: $data['boost'],
            isShiny: $data['is_shiny'],
            gender: PokemonGender::from($data['gender']),
            types: array_map(PokemonType::from(...), $data['types']),
            moveIds: $data['move_ids'],
            maxHp: $data['max_hp'],
            currentHp: $data['current_hp'],
            savedExperience: $data['saved_experience'],
            paidFromLevel: $data['paid_from_level'],
            paidToLevel: $data['paid_to_level'],
        );
    }

    /**
     * @return TowerTeamMemberArray
     */
    public function toArray(): array
    {
        return [
            'pokemon_id'       => $this->pokemonId,
            'species_id'       => $this->speciesId,
            'level'            => $this->level,
            'boost'            => $this->boost,
            'is_shiny'         => $this->isShiny,
            'gender'           => $this->gender->value,
            'types'            => array_map(fn (PokemonType $type) => $type->value, $this->types),
            'move_ids'         => $this->moveIds,
            'max_hp'           => $this->maxHp,
            'current_hp'       => $this->currentHp,
            'saved_experience' => $this->savedExperience,
            'paid_from_level'  => $this->paidFromLevel,
            'paid_to_level'    => $this->paidToLevel,
        ];
    }

    public function isFainted(): bool
    {
        return $this->currentHp === 0;
    }

    public function withCurrentHp(int $currentHp): self
    {
        return self::fromArray([...$this->toArray(), 'current_hp' => $currentHp]);
    }

    public function withExperienceSaved(int $experience): self
    {
        return self::fromArray([...$this->toArray(), 'saved_experience' => $this->savedExperience + $experience]);
    }

    public function withExperiencePaid(int $fromLevel, int $toLevel): self
    {
        return self::fromArray([...$this->toArray(), 'paid_from_level' => $fromLevel, 'paid_to_level' => $toLevel]);
    }

    public function healed(): self
    {
        return $this->withCurrentHp($this->maxHp);
    }

    public function toCombatant(bool $hasEnteredField): Combatant
    {
        return new Combatant(
            pokemonId: $this->pokemonId,
            speciesId: $this->speciesId,
            level: $this->level,
            boost: $this->boost,
            isShiny: $this->isShiny,
            gender: $this->gender,
            types: $this->types,
            moveIds: $this->moveIds,
            maxHp: $this->maxHp,
            currentHp: $this->currentHp,
            ailment: null,
            ailmentTurnsLeft: 0,
            confusionTurnsLeft: 0,
            hasEnteredField: $hasEnteredField,
            usedOncePerBattleMoveIds: [],
        );
    }

    public function equals(ValueObject $other): bool
    {
        return $other instanceof self && $this->toArray() === $other->toArray();
    }
}
