<?php

declare(strict_types=1);

namespace App\Battle\Http\Web\PageProps;

use App\Battle\Enums\BattleScene;
use App\Battle\Mechanics\BallMultiplierCalculator;
use App\Battle\Support\CatchContextBuilder;
use App\BattleTower\Mechanics\TowerFloorCalculator;
use App\BattleTower\Mechanics\TowerOpponentRoller;
use App\BattleTower\Queries\EarlierTowerRunsQuery;
use App\Pokemon\Mechanics\StatsCalculator;
use App\Trainers\Mechanics\TrainerPayoutCalculator;
use App\Trainers\Queries\BadgesQuery;
use App\Trainers\Queries\EliteFourOpponentQuery;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Str;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Shared\Enums\Ailment;
use Shared\Enums\Area;
use Shared\Enums\BattleLogKind;
use Shared\Enums\BattleStatus;
use Shared\Enums\BattleType;
use Shared\Enums\EliteFourRunStatus;
use Shared\Enums\PokemonGender;
use Shared\Enums\PokemonType;
use Shared\Enums\TowerRunStatus;
use Shared\Enums\TrainerRole;
use Shared\Models\Battle;
use Shared\Models\EliteFourRun;
use Shared\Models\InventoryItem;
use Shared\Models\Move;
use Shared\Models\Pokeball;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\TowerRun;
use Shared\Models\Trainer;
use Shared\Models\TrainerVictory;
use Shared\ValueObjects\BattleSide;
use Shared\ValueObjects\Combatant;
use Shared\ValueObjects\ExperienceGain;
use Shared\ValueObjects\TowerTeamMember;

final class BattleShowPageProps implements ProvidesInertiaProperties
{
    /** @var EloquentCollection<string, Species>|null */
    private ?EloquentCollection $species = null;

    /** @var EloquentCollection<string, Move>|null */
    private ?EloquentCollection $moves = null;

    public function __construct(
        private readonly Battle $battle,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toInertiaProperties(RenderContext $context): array
    {
        return [
            'battle'       => $this->getBattleProp(...),
            'player'       => $this->getPlayerProp(...),
            'opponent'     => $this->getOpponentProp(...),
            'moves'        => $this->getMovesProp(...),
            'pokeballs'    => $this->getPokeballsProp(...),
            'result'       => $this->getResultProp(...),
            'eliteFourRun' => $this->getEliteFourRunProp(...),
            'trainer'      => $this->getTrainerProp(...),
            'towerRun'     => $this->getTowerRunProp(...),
        ];
    }

    /**
     * @return array{type: BattleType, scene: BattleScene, status: BattleStatus, area: ?Area, turn: int, log: list<array{turn: int, isEnd: bool, entries: list<array{kind: BattleLogKind, text: string, moveName: ?string}>}>, isAwaitingSendOut: bool}
     */
    private function getBattleProp(): array
    {
        return [
            'type'              => $this->battle->type,
            'scene'             => BattleScene::fromBattleType($this->battle->type),
            'status'            => $this->battle->status,
            'area'              => $this->battle->state->area,
            'turn'              => $this->battle->state->turn,
            'log'               => $this->logByTurn(),
            'isAwaitingSendOut' => $this->battle->status === BattleStatus::ONGOING && $this->battle->state->isAwaitingSendOut,
        ];
    }

    /**
     * @return list<array{turn: int, isEnd: bool, entries: list<array{kind: BattleLogKind, text: string, moveName: ?string}>}>
     */
    private function logByTurn(): array
    {
        $entriesByTurn = [];

        foreach ($this->battle->state->log as $entry) {
            $entriesByTurn[$entry->turn][] = [
                'kind'     => $entry->kind,
                'text'     => $entry->text,
                'moveName' => $entry->moveName,
            ];
        }

        krsort($entriesByTurn);

        return array_map(
            fn (int $turn, array $entries) => [
                'turn'    => $turn,
                'isEnd'   => $this->battle->status !== BattleStatus::ONGOING && $turn === $this->battle->state->endTurn(),
                'entries' => $entries,
            ],
            array_keys($entriesByTurn),
            $entriesByTurn,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function getPlayerProp(): array
    {
        $side      = $this->battle->state->playerSide;
        $combatant = $side->activeCombatant();
        $species   = $this->speciesOf($combatant);

        return [
            ...$this->combatantDetails($combatant, $species),
            'sprite'    => $species->getDisplayBackSprite($combatant->gender, $combatant->isShiny),
            'currentHp' => $combatant->currentHp,
            'maxHp'     => $combatant->maxHp,
            'team'      => $this->playerTeam($side),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getOpponentProp(): array
    {
        $side      = $this->battle->state->opponentSide;
        $combatant = $side->activeCombatant();
        $species   = $this->speciesOf($combatant);

        return [
            ...$this->combatantDetails($combatant, $species),
            'sprite'    => $species->getDisplayFrontSprite($combatant->gender, $combatant->isShiny),
            'currentHp' => $combatant->currentHp,
            'maxHp'     => $combatant->maxHp,
            'team'      => $this->opponentTeam($side),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getMovesProp(): array
    {
        return array_map(fn (Move $move) => [
            'id'            => $move->id,
            'name'          => $move->name,
            'type'          => $move->type,
            'isZMove'       => $move->is_z_move,
            'isDynamaxMove' => $move->is_dynamax_move,
        ], $this->existingMovesOf($this->battle->state->playerSide->activeCombatant()));
    }

    /**
     * @return list<array{slug: string, name: string, sprite: ?string, quantity: int, multiplier: int|float, isBoosted: bool}>
     */
    private function getPokeballsProp(): array
    {
        if ($this->battle->type !== BattleType::WILD || $this->battle->status !== BattleStatus::ONGOING) {
            return [];
        }

        $catchContext             = new CatchContextBuilder()->build($this->battle);
        $ballMultiplierCalculator = new BallMultiplierCalculator;

        return $this->battle->user
            ->inventoryItems()
            ->pokeballs()
            ->owned()
            ->with('item')
            ->get()
            ->map(function (InventoryItem $inventoryItem) use ($catchContext, $ballMultiplierCalculator) {
                /** @var Pokeball $pokeball */
                $pokeball   = $inventoryItem->item;
                $multiplier = $ballMultiplierCalculator->multiplier($pokeball, $catchContext);

                return [
                    'slug'       => $pokeball->slug,
                    'name'       => $pokeball->name,
                    'sprite'     => $pokeball->sprite,
                    'quantity'   => $inventoryItem->quantity,
                    'multiplier' => round($multiplier, 1) |> toIntIfWhole(...),
                    'isBoosted'  => $multiplier > $pokeball->catch_rate,
                ];
            })
            ->sortBy([['isBoosted', 'desc'], ['multiplier', 'desc'], ['name', 'asc']])
            ->all() |> array_values(...);
    }

    /**
     * @return array{experienceGains: list<array{name: string, portrait: ?string, gender: PokemonGender, earnedExperience: int, levelBefore: int, levelAfter: int, isFromExperienceShare: bool, isAtMaxLevel: bool}>, caughtPokemon: array{name: string, pokeballName: string, isInParty: bool}|null}|null
     */
    private function getResultProp(): ?array
    {
        if ($this->battle->status === BattleStatus::ONGOING) {
            return null;
        }

        $combatants = $this->battle->state->playerSide->combatants;
        $gains      = array_filter(
            $this->battle->state->experienceGains,
            fn (ExperienceGain $gain) => $gain->earnedExperience > 0 || $gain->isAtMaxLevel,
        ) |> array_values(...);

        return [
            'experienceGains' => array_map(function (ExperienceGain $gain) use ($combatants) {
                $combatant = $combatants[$gain->combatantIndex];

                return [
                    'name'                  => $this->speciesOf($combatant)->getDisplayName($combatant->isShiny),
                    'portrait'              => $this->portraitOf($combatant),
                    'gender'                => $combatant->gender,
                    'earnedExperience'      => $gain->earnedExperience,
                    'levelBefore'           => $gain->levelBefore,
                    'levelAfter'            => $gain->levelAfter,
                    'isFromExperienceShare' => $gain->isFromExperienceShare,
                    'isAtMaxLevel'          => $gain->isAtMaxLevel,
                ];
            }, $gains),
            'caughtPokemon' => $this->caughtPokemonDetails(),
            'money'         => $this->moneyReward(),
            'badge'         => $this->badgeReward(),
        ];
    }

    /**
     * @return array{amount: int, fullAmount: int}|null
     */
    private function moneyReward(): ?array
    {
        $isPaidBattle = in_array($this->battle->type, [BattleType::TRAINER, BattleType::GYM], true);

        if (! $isPaidBattle || $this->battle->status !== BattleStatus::WON || $this->battle->state->trainerPayout === 0) {
            return null;
        }

        return [
            'amount'     => new TrainerPayoutCalculator()->battlePayout($this->battle->state),
            'fullAmount' => $this->battle->state->trainerPayout,
        ];
    }

    /**
     * @return array{name: string, regionLabel: string, regionBadgeCount: int, regionGymCount: int, isNew: bool}|null
     */
    private function badgeReward(): ?array
    {
        $leader = $this->trainer();

        if ($this->battle->type !== BattleType::GYM || $this->battle->status !== BattleStatus::WON || $leader?->region === null || $leader->badge_name === null) {
            return null;
        }

        $victory = TrainerVictory::query()->whereBelongsTo($this->battle->user)->whereBelongsTo($leader)->first();

        return [
            'name'             => $leader->badge_name,
            'regionLabel'      => $leader->region->label(),
            'regionBadgeCount' => new BadgesQuery()->handle($this->battle->user, $leader->region)->count(),
            'regionGymCount'   => Trainer::query()->where('region', $leader->region)->where('role', TrainerRole::GYM_LEADER)->count(),
            'isNew'            => $victory !== null && $this->battle->created_at !== null && $victory->first_won_at->greaterThanOrEqualTo($this->battle->created_at),
        ];
    }

    /**
     * @return array{name: string, pokeballName: string, isInParty: bool}|null
     */
    private function caughtPokemonDetails(): ?array
    {
        if ($this->battle->state->caughtPokemonId === null) {
            return null;
        }

        $pokemon = Pokemon::query()
            ->with(['species', 'pokeball'])
            ->whereBelongsTo($this->battle->user)
            ->find($this->battle->state->caughtPokemonId);

        if ($pokemon === null) {
            return null;
        }

        return [
            'name'         => $pokemon->getDisplayName(),
            'pokeballName' => $pokemon->pokeball->name,
            'isInParty'    => $pokemon->in_party,
        ];
    }

    private function portraitOf(Combatant $combatant): ?string
    {
        $portraits = $this->speciesOf($combatant)->portraits;

        return $combatant->isShiny ? $portraits->shiny : $portraits->regular;
    }

    /**
     * @return array<string, mixed>
     */
    private function combatantDetails(Combatant $combatant, Species $species): array
    {
        return [
            'name'    => $species->getDisplayName($combatant->isShiny),
            'gender'  => $combatant->gender,
            'level'   => $combatant->level,
            'boost'   => $combatant->boost,
            'isShiny' => $combatant->isShiny,
            'ailment' => $combatant->ailment,
        ];
    }

    /**
     * @return list<array{name: ?string, portrait: ?string, gender: ?PokemonGender, level: ?int, boost: ?int, isShiny: ?bool, statBonuses: ?array{hp: int|float, attack: int|float, damageTaken: int|float}, types: ?list<PokemonType>, moves: ?list<array{name: string, type: PokemonType, power: ?int}>, currentHp: ?int, maxHp: ?int, isFainted: bool, isActive: bool, isRevealed: bool}>
     */
    private function opponentTeam(BattleSide $side): array
    {
        return array_map(function (Combatant $combatant, int $index) use ($side) {
            $isActive = $index === $side->activeIndex;

            if (! $this->isRevealedOpponent($combatant, $index)) {
                return [
                    'name'        => null,
                    'portrait'    => null,
                    'gender'      => null,
                    'level'       => null,
                    'boost'       => null,
                    'isShiny'     => null,
                    'statBonuses' => null,
                    'types'       => null,
                    'moves'       => null,
                    'currentHp'   => null,
                    'maxHp'       => null,
                    'isFainted'   => false,
                    'isActive'    => false,
                    'isRevealed'  => false,
                ];
            }

            return [
                'name'        => $this->speciesOf($combatant)->getDisplayName($combatant->isShiny),
                'portrait'    => $this->portraitOf($combatant),
                'gender'      => $combatant->gender,
                'level'       => $combatant->level,
                'boost'       => $combatant->boost,
                'isShiny'     => $combatant->isShiny,
                'statBonuses' => $this->statBonusesOf($combatant),
                'types'       => $combatant->types,
                'moves'       => $this->moveDetailsOf($combatant),
                'currentHp'   => $combatant->currentHp,
                'maxHp'       => $combatant->maxHp,
                'isFainted'   => $combatant->isFainted(),
                'isActive'    => $isActive,
                'isRevealed'  => true,
            ];
        }, $side->combatants, array_keys($side->combatants));
    }

    /**
     * @return list<array{name: string, portrait: ?string, gender: PokemonGender, level: int, boost: int, isShiny: bool, statBonuses: array{hp: int|float, attack: int|float, damageTaken: int|float}, types: list<PokemonType>, moves: list<array{name: string, type: PokemonType, power: ?int}>, currentHp: int, maxHp: int, ailment: ?Ailment, isFainted: bool, isActive: bool}>
     */
    private function playerTeam(BattleSide $side): array
    {
        return array_map(fn (Combatant $combatant, int $index) => [
            'name'        => $this->speciesOf($combatant)->getDisplayName($combatant->isShiny),
            'portrait'    => $this->portraitOf($combatant),
            'gender'      => $combatant->gender,
            'level'       => $combatant->level,
            'boost'       => $combatant->boost,
            'isShiny'     => $combatant->isShiny,
            'statBonuses' => $this->statBonusesOf($combatant),
            'types'       => $combatant->types,
            'moves'       => $this->moveDetailsOf($combatant),
            'currentHp'   => $combatant->currentHp,
            'maxHp'       => $combatant->maxHp,
            'ailment'     => $combatant->ailment,
            'isFainted'   => $combatant->isFainted(),
            'isActive'    => $index === $side->activeIndex,
        ], $side->combatants, array_keys($side->combatants));
    }

    private function speciesOf(Combatant $combatant): Species
    {
        return $this->loadedSpecies()->findOrFail($combatant->speciesId);
    }

    /**
     * @return EloquentCollection<string, Species>
     */
    private function loadedSpecies(): EloquentCollection
    {
        return $this->species ??= Species::query()
            ->whereKey(array_map(
                fn (Combatant $combatant) => $combatant->speciesId,
                [...$this->battle->state->playerSide->combatants, ...$this->battle->state->opponentSide->combatants],
            ))
            ->get()
            ->keyBy('id');
    }

    private function isRevealedOpponent(Combatant $combatant, int $index): bool
    {
        $keepsTeamSecret = in_array($this->battle->type, [BattleType::GYM, BattleType::ELITE_FOUR], true);

        return ! $keepsTeamSecret
            || $combatant->hasEnteredField
            || $index === $this->battle->state->opponentSide->activeIndex;
    }

    /**
     * @return array{hp: int|float, attack: int|float, damageTaken: int|float}
     */
    private function statBonusesOf(Combatant $combatant): array
    {
        $statsCalculator = new StatsCalculator;

        return [
            'hp'          => round($statsCalculator->hpBonusPercentage($combatant->boost, $combatant->isShiny), 1) |> toIntIfWhole(...),
            'attack'      => round($statsCalculator->damageDoneBonusPercentage($combatant->boost, $combatant->isShiny), 1) |> toIntIfWhole(...),
            'damageTaken' => round($statsCalculator->damageTakenChangePercentage($combatant->boost, $combatant->isShiny), 1) |> toIntIfWhole(...),
        ];
    }

    /**
     * @return list<array{name: string, type: PokemonType, power: ?int}>
     */
    private function moveDetailsOf(Combatant $combatant): array
    {
        return array_map(fn (Move $move) => [
            'name'  => $move->name,
            'type'  => $move->type,
            'power' => $move->power,
        ], $this->existingMovesOf($combatant));
    }

    /**
     * @return list<Move>
     */
    private function existingMovesOf(Combatant $combatant): array
    {
        return array_map($this->shownMoves()->get(...), $combatant->moveIds)
            |> array_filter(...)
            |> array_values(...);
    }

    /**
     * @return EloquentCollection<string, Move>
     */
    private function shownMoves(): EloquentCollection
    {
        if ($this->moves !== null) {
            return $this->moves;
        }

        $revealedOpponents = array_filter(
            $this->battle->state->opponentSide->combatants,
            $this->isRevealedOpponent(...),
            ARRAY_FILTER_USE_BOTH,
        );

        return $this->moves = Move::query()
            ->whereKey(array_merge(...array_map(
                fn (Combatant $combatant) => $combatant->moveIds,
                [...$this->battle->state->playerSide->combatants, ...array_values($revealedOpponents)],
            )))
            ->get()
            ->keyBy('id');
    }

    /**
     * @return array{regionLabel: string, status: EliteFourRunStatus, beatenCount: int, stageCount: int, opponentName: string|null, nextOpponentName: string|null, firstMemberName: string|null, championPrize: int, steps: list<array{name: string|null, isBeaten: bool, isCurrent: bool}>}|null
     */
    private function getEliteFourRunProp(): ?array
    {
        $run = $this->eliteFourRun();

        if ($run === null) {
            return null;
        }

        $isActive   = $run->status === EliteFourRunStatus::ACTIVE;
        $isWon      = $run->status === EliteFourRunStatus::WON;
        $stageNames = $this->eliteFourStageNames($run);

        return [
            'regionLabel'      => $run->region->label(),
            'status'           => $run->status,
            'beatenCount'      => $isWon ? EliteFourRun::CHAMPION_STAGE : $run->stage - 1,
            'stageCount'       => EliteFourRun::CHAMPION_STAGE,
            'opponentName'     => $this->battle->state->trainerName,
            'nextOpponentName' => $isActive && $this->battle->status !== BattleStatus::ONGOING ? $stageNames[$run->stage] : null,
            'firstMemberName'  => $stageNames[1],
            'championPrize'    => $run->champion_prize,
            'steps'            => array_map(fn (int $stage) => [
                'name'      => $stageNames[$stage],
                'isBeaten'  => $isWon || $stage < $run->stage,
                'isCurrent' => ! $isWon && $stage === $run->stage,
            ], array_keys($stageNames)),
        ];
    }

    /**
     * @return array<int, string|null>
     */
    private function eliteFourStageNames(EliteFourRun $run): array
    {
        $stageNames = [];

        foreach (range(1, EliteFourRun::CHAMPION_STAGE) as $stage) {
            $stageNames[$stage] = new EliteFourOpponentQuery()->handle($run->region, $stage)->value('name');
        }

        return $stageNames;
    }

    private function eliteFourRun(): ?EliteFourRun
    {
        if ($this->battle->type !== BattleType::ELITE_FOUR) {
            return null;
        }

        return once(fn () => EliteFourRun::query()->where('battle_id', $this->battle->id)->first());
    }

    /**
     * @return array{name: string, shortName: string, sprite: string|null, description: string}|null
     */
    private function getTrainerProp(): ?array
    {
        $trainerName = $this->battle->state->trainerName;

        if ($this->battle->type === BattleType::WILD || $trainerName === null) {
            return null;
        }

        $trainer = $this->trainer();

        return [
            'name'        => $trainerName,
            'shortName'   => $this->trainerShortName($trainerName, $trainer),
            'sprite'      => $trainer?->sprite,
            'description' => $this->trainerBattleDescription($trainerName, $trainer),
        ];
    }

    private function trainerShortName(string $trainerName, ?Trainer $trainer): string
    {
        return match ($this->battle->type) {
            BattleType::GYM, BattleType::ELITE_FOUR => $trainer->name ?? $trainerName,
            BattleType::BATTLE_TOWER                => Str::after($trainerName, TowerOpponentRoller::TRAINER_CLASS . ' '),
            default                                 => $trainerName,
        };
    }

    private function trainerBattleDescription(string $trainerName, ?Trainer $trainer): string
    {
        return match ($this->battle->type) {
            BattleType::GYM => implode(' · ', array_filter([
                $trainer?->region === null ? 'Gym' : "{$trainer->region->label()} Gym {$trainer->position}",
                $trainer?->gym_type?->label(),
            ])),
            BattleType::ELITE_FOUR => sprintf(
                '%s Elite Four · battle %d of %d',
                $trainer?->region?->label() ?? $this->eliteFourRun()?->region->label() ?? '',
                $trainer?->role === TrainerRole::CHAMPION ? EliteFourRun::CHAMPION_STAGE : ($trainer->position ?? 1),
                EliteFourRun::CHAMPION_STAGE,
            ),
            BattleType::BATTLE_TOWER => $trainerName,
            default                  => 'Trainer battle',
        };
    }

    private function trainer(): ?Trainer
    {
        $trainerId = $this->battle->state->trainerId;

        return $trainerId === null ? null : once(fn () => Trainer::query()->find($trainerId));
    }

    /**
     * @return array{floor: int, isRunActive: bool, isCheckpointCleared: bool, floorBattlePoints: int, floorsClimbed: int, battlePointsEarned: int, nextFloor: int, nextCheckpoint: int, topFloor: int, isNewBest: bool, paidExperience: list<array{name: string, portrait: string|null, gender: PokemonGender, earnedExperience: int, levelBefore: int|null, levelAfter: int|null}>}|null
     */
    private function getTowerRunProp(): ?array
    {
        if ($this->battle->type !== BattleType::BATTLE_TOWER) {
            return null;
        }

        $run = TowerRun::query()->where('battle_id', $this->battle->id)->first();

        if ($run === null) {
            return null;
        }

        $calculator    = new TowerFloorCalculator;
        $isWon         = $this->battle->status === BattleStatus::WON;
        $floor         = $isWon ? $run->floor - 1 : $run->floor;
        $isRunActive   = $run->status === TowerRunStatus::ACTIVE;
        $floorsClimbed = $run->floor - 1;

        return [
            'floor'               => $floor,
            'isRunActive'         => $isRunActive,
            'isCheckpointCleared' => $isWon && $calculator->isCheckpoint($floor),
            'floorBattlePoints'   => $calculator->battlePoints($floor),
            'floorsClimbed'       => $floorsClimbed,
            'battlePointsEarned'  => $run->battle_points_earned,
            'nextFloor'           => $run->floor,
            'nextCheckpoint'      => $calculator->nextCheckpoint($run->floor),
            'topFloor'            => (int) config('game.battle_tower.top_floor'),
            'isNewBest'           => ! $isRunActive && $floorsClimbed > 0 && $floorsClimbed >= (int) new EarlierTowerRunsQuery()->handle($run)->max('floor'),
            'paidExperience'      => $isRunActive ? [] : array_map(fn (TowerTeamMember $member) => [
                'name'             => $this->loadedSpecies()->findOrFail($member->speciesId)->getDisplayName($member->isShiny),
                'portrait'         => $this->loadedSpecies()->findOrFail($member->speciesId)->getDisplayPortrait($member->isShiny),
                'gender'           => $member->gender,
                'earnedExperience' => $member->savedExperience,
                'levelBefore'      => $member->paidFromLevel,
                'levelAfter'       => $member->paidToLevel,
            ], $run->team->members),
        ];
    }
}
