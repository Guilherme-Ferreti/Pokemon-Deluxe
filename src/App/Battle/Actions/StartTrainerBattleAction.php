<?php

declare(strict_types=1);

namespace App\Battle\Actions;

use App\Battle\Exceptions\BattleAlreadyInProgressException;
use App\Battle\Exceptions\EmptyPartyException;
use App\Battle\Support\LockKeys;
use App\Battle\ValueObjects\OpponentPokemon;
use App\Pokemon\Exceptions\PokemonOnTradeHoldException;
use App\Pokemon\Mechanics\StatsCalculator;
use App\Pokemon\ValueObjects\NewPokemon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;
use Shared\Enums\BattleLogKind;
use Shared\Enums\BattleStatus;
use Shared\Enums\BattleType;
use Shared\Models\Battle;
use Shared\Models\Move;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\Trainer;
use Shared\Models\TrainerPokemon;
use Shared\Models\User;
use Shared\ValueObjects\BattleLogEntry;
use Shared\ValueObjects\BattleSide;
use Shared\ValueObjects\BattleState;
use Shared\ValueObjects\Combatant;

final class StartTrainerBattleAction
{
    private User $user;

    private BattleType $type;

    /** @var list<TrainerPokemon|OpponentPokemon> */
    private array $opponentTeam;

    private ?Trainer $trainer = null;

    /** @var list<string>|null */
    private ?array $playerPokemonIds = null;

    private bool $healsAfter;

    private ?string $trainerName = null;

    private ?int $payout = null;

    /** @var list<Combatant>|null */
    private ?array $playerCombatants = null;

    /** @var list<Combatant> */
    private array $builtPlayerCombatants;

    /** @var list<OpponentPokemon> */
    private array $opponentPokemon;

    /**
     * @param  array<int, TrainerPokemon|OpponentPokemon>  $opponentTeam
     * @param  list<string>|null  $playerPokemonIds
     * @param  list<Combatant>|null  $playerCombatants
     */
    public function handle(User $user, BattleType $type, array $opponentTeam, ?Trainer $trainer, ?array $playerPokemonIds = null, bool $healsAfter = true, ?string $trainerName = null, ?int $payout = null, ?array $playerCombatants = null): Battle
    {
        $this->user             = $user;
        $this->type             = $type;
        $this->opponentTeam     = array_values($opponentTeam);
        $this->trainer          = $trainer;
        $this->playerPokemonIds = $playerPokemonIds;
        $this->healsAfter       = $healsAfter;
        $this->trainerName      = $trainerName;
        $this->payout           = $payout;
        $this->playerCombatants = $playerCombatants;

        $this->ensureTypeIsATrainerBattle();
        $this->ensureOpponentTeamIsNotEmpty();

        return Cache::withoutOverlapping(
            key: LockKeys::startBattle($user->id),
            callback: fn () => $this->startBattle(),
        );
    }

    private function startBattle(): Battle
    {
        $this->ensureNoBattleIsOngoing();

        $this->builtPlayerCombatants = $this->playerCombatants ?? $this->buildPlayerCombatants();

        $this->ensurePlayerTeamIsNotEmpty();

        $this->opponentPokemon = array_map($this->toOpponentPokemon(...), $this->opponentTeam);

        $trainerName       = $this->trainerName();
        $playerActiveIndex = $this->playerActiveIndex();

        return Battle::create([
            'user_id' => $this->user->id,
            'type'    => $this->type,
            'status'  => BattleStatus::ONGOING,
            'state'   => new BattleState(
                turn: 1,
                playerSide: new BattleSide(combatants: $this->builtPlayerCombatants, activeIndex: $playerActiveIndex),
                opponentSide: new BattleSide(combatants: $this->buildOpponentCombatants(), activeIndex: 0),
                isAwaitingSendOut: false,
                log: [
                    new BattleLogEntry(0, BattleLogKind::INFO, "{$trainerName} wants to battle!"),
                    new BattleLogEntry(0, BattleLogKind::EVENT, "{$trainerName} sent out {$this->firstOpponentName()}!"),
                    new BattleLogEntry(0, BattleLogKind::EVENT, "Go! {$this->combatantName($this->builtPlayerCombatants[$playerActiveIndex])}!"),
                ],
                trainerId: $this->trainer?->id,
                trainerName: $trainerName,
                healsAfter: $this->healsAfter,
                trainerPayout: $this->payout ?? $this->trainer->payout ?? 0,
            ),
        ]);
    }

    private function ensureTypeIsATrainerBattle(): void
    {
        throw_if($this->type === BattleType::WILD, InvalidArgumentException::class, 'A trainer battle cannot be a wild battle.');
    }

    private function ensureOpponentTeamIsNotEmpty(): void
    {
        throw_if($this->opponentTeam === [], InvalidArgumentException::class, 'The opponent team must have at least one Pokémon.');
    }

    private function ensureNoBattleIsOngoing(): void
    {
        throw_if($this->user->battles()->ongoing()->exists(), BattleAlreadyInProgressException::class);
    }

    private function ensurePlayerTeamIsNotEmpty(): void
    {
        throw_if($this->builtPlayerCombatants === [], EmptyPartyException::class);
    }

    /**
     * @return EloquentCollection<int, Pokemon>
     */
    private function loadPlayerPokemon(): EloquentCollection
    {
        $query = $this->user->pokemon()->with('species:id,name,types', 'activeMoves:id');

        if ($this->playerPokemonIds === null) {
            return $query->inPartyOrder()->get();
        }

        $playerPokemonIds = $this->playerPokemonIds;

        $playerPokemon = $query->whereKey($playerPokemonIds)
            ->get()
            ->sortBy(fn (Pokemon $pokemon) => array_search($pokemon->id, $playerPokemonIds, true))
            ->values();

        $missingPokemonIds = array_diff($playerPokemonIds, $playerPokemon->modelKeys());

        throw_if($missingPokemonIds !== [], InvalidArgumentException::class, sprintf('Pokémon [%s] do not belong to the player.', implode(', ', $missingPokemonIds)));

        $heldPokemon = $playerPokemon->first(fn (Pokemon $pokemon) => $pokemon->is_on_trade_hold);

        throw_if($heldPokemon !== null, fn () => new PokemonOnTradeHoldException($heldPokemon->getDisplayName()));

        return $playerPokemon;
    }

    private function playerActiveIndex(): int
    {
        foreach ($this->builtPlayerCombatants as $index => $combatant) {
            if ($combatant->hasEnteredField) {
                return $index;
            }
        }

        throw new InvalidArgumentException('One player combatant must start on the field.');
    }

    private function combatantName(Combatant $combatant): string
    {
        return Species::query()->findOrFail($combatant->speciesId)->getDisplayName($combatant->isShiny);
    }

    private function trainerName(): string
    {
        if ($this->trainerName !== null) {
            return $this->trainerName;
        }

        return $this->trainer === null ? 'Your opponent' : "{$this->trainer->trainer_class} {$this->trainer->name}";
    }

    private function firstOpponentName(): string
    {
        $firstOpponent = $this->opponentPokemon[0]->pokemon;

        return $firstOpponent->species->getDisplayName($firstOpponent->isShiny);
    }

    private function toOpponentPokemon(TrainerPokemon|OpponentPokemon $teamMember): OpponentPokemon
    {
        if ($teamMember instanceof OpponentPokemon) {
            return $teamMember;
        }

        $moveIdsBySlug = Move::query()->whereIn('slug', $teamMember->move_slugs)->pluck('id', 'slug');

        return new OpponentPokemon(
            pokemon: new NewPokemon(
                species: $teamMember->species,
                level: $teamMember->level,
                isShiny: $teamMember->is_shiny,
                gender: $teamMember->gender,
            ),
            boost: $teamMember->boost,
            moveIds: array_map(fn (string $slug) => (string) $moveIdsBySlug->get($slug), $teamMember->move_slugs),
        );
    }

    /**
     * @return list<Combatant>
     */
    private function buildPlayerCombatants(): array
    {
        return array_values($this->loadPlayerPokemon()
            ->map(fn (Pokemon $pokemon, int $index) => $this->buildPlayerCombatant($pokemon, isFirst: $index === 0))
            ->all());
    }

    private function buildPlayerCombatant(Pokemon $pokemon, bool $isFirst): Combatant
    {
        $maxHp = $pokemon->getStats()->hp;

        return new Combatant(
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
            ailment: null,
            ailmentTurnsLeft: 0,
            confusionTurnsLeft: 0,
            hasEnteredField: $isFirst,
            usedOncePerBattleMoveIds: [],
        );
    }

    /**
     * @return list<Combatant>
     */
    private function buildOpponentCombatants(): array
    {
        return array_map(
            fn (OpponentPokemon $opponent, int $index) => $this->buildOpponentCombatant($opponent, isFirst: $index === 0),
            $this->opponentPokemon,
            array_keys($this->opponentPokemon),
        );
    }

    private function buildOpponentCombatant(OpponentPokemon $opponent, bool $isFirst): Combatant
    {
        $pokemon = $opponent->pokemon;
        $maxHp   = new StatsCalculator()->calculate($pokemon->level, boost: $opponent->boost, isShiny: $pokemon->isShiny)->hp;

        return new Combatant(
            pokemonId: null,
            speciesId: $pokemon->species->id,
            level: $pokemon->level,
            boost: $opponent->boost,
            isShiny: $pokemon->isShiny,
            gender: $pokemon->gender,
            types: array_values($pokemon->species->types->all()),
            moveIds: $opponent->moveIds,
            maxHp: $maxHp,
            currentHp: $maxHp,
            ailment: null,
            ailmentTurnsLeft: 0,
            confusionTurnsLeft: 0,
            hasEnteredField: $isFirst,
            usedOncePerBattleMoveIds: [],
        );
    }
}
