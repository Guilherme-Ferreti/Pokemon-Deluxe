<?php

declare(strict_types=1);

namespace Shared\ValueObjects;

use Closure;
use InvalidArgumentException;
use Shared\Interfaces\ValueObject;

/**
 * @phpstan-import-type TowerTeamMemberArray from TowerTeamMember
 *
 * @phpstan-type TowerTeamArray list<TowerTeamMemberArray>
 */
final readonly class TowerTeam implements ValueObject
{
    /**
     * @param  list<TowerTeamMember>  $members
     */
    public function __construct(public array $members)
    {
        throw_if($members === [], InvalidArgumentException::class, 'A Tower team must have at least one Pokémon.');

        $pokemonIds = $this->pokemonIds();

        throw_if(count(array_unique($pokemonIds)) !== count($pokemonIds), InvalidArgumentException::class, 'A Tower team cannot hold the same Pokémon twice.');
    }

    /**
     * @param  TowerTeamArray  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(array_map(TowerTeamMember::fromArray(...), $data));
    }

    /**
     * @return TowerTeamArray
     */
    public function toArray(): array
    {
        return array_map(fn (TowerTeamMember $member): array => $member->toArray(), $this->members);
    }

    /**
     * @return list<string>
     */
    public function pokemonIds(): array
    {
        return array_map(fn (TowerTeamMember $member) => $member->pokemonId, $this->members);
    }

    public function contains(string $pokemonId): bool
    {
        return in_array($pokemonId, $this->pokemonIds(), true);
    }

    public function firstAliveIndex(): ?int
    {
        foreach ($this->members as $index => $member) {
            if (! $member->isFainted()) {
                return $index;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $pokemonIds
     */
    public function reordered(array $pokemonIds): self
    {
        $sortedPokemonIds  = $pokemonIds;
        $currentPokemonIds = $this->pokemonIds();

        sort($sortedPokemonIds);
        sort($currentPokemonIds);

        throw_if($sortedPokemonIds !== $currentPokemonIds, InvalidArgumentException::class, 'A new Tower team order must list exactly the run\'s Pokémon.');

        $membersByPokemonId = array_combine($this->pokemonIds(), $this->members);

        return new self(array_map(fn (string $pokemonId) => $membersByPokemonId[$pokemonId], $pokemonIds));
    }

    /**
     * @param  Closure(TowerTeamMember): TowerTeamMember  $change
     */
    public function mapMembers(Closure $change): self
    {
        return new self(array_map($change, $this->members));
    }

    public function healed(): self
    {
        return $this->mapMembers(fn (TowerTeamMember $member) => $member->healed());
    }

    /**
     * @return list<Combatant>
     */
    public function toCombatants(): array
    {
        $firstAliveIndex = $this->firstAliveIndex();

        return array_map(
            fn (TowerTeamMember $member, int $index) => $member->toCombatant(hasEnteredField: $index === $firstAliveIndex),
            $this->members,
            array_keys($this->members),
        );
    }

    public function equals(ValueObject $other): bool
    {
        return $other instanceof self && $this->toArray() === $other->toArray();
    }
}
