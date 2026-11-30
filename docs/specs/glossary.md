# Glossary and naming guide

One name per idea, used everywhere: specs, code, database, tests and UI. When you need a name, look here first. If the idea is missing, build the name from the recipes below and add it to this file in the same change.

**These are ideas, not final names.** The names here and in [tasks.md](tasks.md) are suggestions to start from, so nobody has to invent names from scratch. The final name is decided when a task is built, and it may differ (a Checker that returns a bool, a method named after what it answers, an existing method such as `getStats()` that keeps its `get` prefix). When it does, update this file and the later tasks that use the name in the same change.

## Game terms

| Term in the specs | Name in code | Notes |
| --- | --- | --- |
| Boost / boost level | `boost` (column, property, variable) | 0–100. Never "power", "rank" or "plus". |
| Boost stone | `BoostStone` / `boost_stone` | |
| Shiny | `is_shiny` (column), `isShiny` (variable) | |
| Stats | `PokemonStats` | Value object holding `hp`, `attack`, `defense`. |
| HP | `hp`, `maxHp`, `currentHp` | `maxHp` is the full value; `currentHp` is during battle (`Combatant`, stored as `max_hp` / `current_hp`). |
| Attack | `attack` | A damage multiplier, not a number shown as "Attack 120". |
| Defense | `defense` | A damage-taken multiplier: 1 ÷ (1 + boost ÷ 100), x 0.75 when shiny. Shown to players as "Damage taken" (`damageTakenChangePercentage()`). |
| Known moves (the pool) | `knownMoves()` relation | Every move the Pokémon has learned. |
| Active moves (the 4 slots) | `activeMoves()` relation, `slot` (1–4) | Known moves with a slot. |
| Base moves | `baseMoves()` (species) | Already in the code. |
| STAB | `stab` | Same-type attack bonus. |
| Critical hit | `isCriticalHit` | |
| Random factor | `randomFactor` | 0.85–1.0 damage spread, rolled by the caller and passed to `DamageCalculator`. |
| Move hit | `MoveHit` | One hit of a move use, with its own `isCriticalHit` and `randomFactor`. A multi-hit move has several. |
| Move outcome | `MoveOutcome` | Everything the dice decided for one move use: `hasHit`, `hits`, `causesFlinch`, `inflictedAilment`. |
| Type effectiveness | `typeMultiplier` | x0, x0.25, x0.5, x1, x2, x4. |
| Ailment / status effect | `Ailment` enum (existing) | Burn, poison, paralysis, sleep, freeze, confusion. |
| Action blocker | `ActionBlocker` enum | Why a Pokémon can't act this turn: `FROZEN`, `ASLEEP`, `HURT_ITSELF_IN_CONFUSION`, `PARALYZED`. |
| Turn action outcome | `TurnActionOutcome` enum | What happened when one side acted in a turn: `SKIPPED` (already fainted), `BLOCKED` (by an action blocker or a flinch), `MISSED`, `NO_EFFECT` (immune defender), `USED`, `CAUSED_FLINCH`, `KNOCKED_OUT`. |
| Ailment infliction | `AilmentInflictionChecker::canInflict()` | Whether a move's ailment can land on the target: not fainted, no major ailment yet (or not confused yet, for confusion), and not a type immune to it. |
| Move usability | `MoveUsabilityChecker` | Whether a combatant can still use a move: `isOncePerBattleMoveAlreadyUsed()` (Z-Moves and Dynamax moves, once per battle), `isDynamaxMoveAllowed()` (only G-Max species), `isUsable()` for both. |
| Turn order roll | `TurnOrderRoller::rollIsPlayerFirst()` | Rolls `TurnOrderCalculator::firstMoverChance()`. |
| Opponent move roll | `OpponentMoveRoller::rollMoveId()` | Picks one of the opponent's usable moves. |
| Turn data | `TurnData` (`App\Battle\Data`) | What the turn pipeline carries: the battle, the move slot (`playerMove()` reads the move in it), the state, the opponent's chosen move (`opponentMove`), the turn order, each side's action (`playerAction`, `opponentAction`, null until that side acts) and the log entries (`logEntries`, written by `log()` and `logDamage()`). |
| Turn action data | `TurnActionData` (`App\Battle\Data`) | One side's action in a turn, sent through the turn action pipeline: its `side`, `move`, `blocker`, `isConfusionChecked`, `moveOutcome`, `typeMultiplier` and `outcome`. |
| Battle side | `Side` (`App\Battle\Enums`): `PLAYER`, `OPPONENT`; `other()` | Which side of a battle acts, defends or flinches. Not to be confused with the `BattleSide` value object, which holds one side's team. |
| Turn pipeline | `App\Battle\Pipes\Turn\*` | The steps of `TakeTurnAction`: ready check, loading, the player's move check (`EnsurePlayerMoveIsUsable`), the opponent's move choice, turn order, actions, end-of-turn damage, saving. |
| Turn action pipeline | `App\Battle\Pipes\TurnAction\*` | One side's action (`TurnActionData`), run by `TakeActions` for each side: skips, status checks, the move, hits and ailments. |
| Battle | `Battle` model | One fight, saved on the server. |
| Battle state | `BattleState`, `state` column | Everything that changes during a battle (turn, both sides, log), saved as JSON with `AsBattleState`. |
| Battle side | `BattleSide` | The player's or the opponent's team in a battle. |
| Combatant | `Combatant` | One Pokémon inside a battle (a snapshot, not the `Pokemon` model). |
| Active combatant | `activeIndex` on `BattleSide` | The one currently on the field. |
| Turn | `turn` | Both sides acting once. |
| Battle log | `log` (`list<BattleLogEntry>`), `BattleLogCard` | What happened, turn by turn; the page shows the newest turn first. |
| Battle log entry | `BattleLogEntry` (`turn`, `kind`, `text`, `moveName`), `BattleState::withLogEntries()` | One message. `turn` 0 is before the first turn; lines logged between turns use `BattleState::lastPlayedTurn()`. Only `MOVE` entries have a `moveName`. |
| Battle log kind | `BattleLogKind` enum (`Shared\Enums`): `MOVE`, `DAMAGE`, `DETAIL`, `INFO`, `EVENT`, `RESULT` | How the page styles an entry: move names in bold, damage and details small and muted, the battle's result ("You won!", "You lost...", "You got away safely!") in bold. |
| Ongoing battle | `Battle::ongoing()` scope | The user's battle with status `ONGOING`. |
| Recently ended battle | `Battle::recentlyEnded()` scope, `game.battle.end_screen_minutes` | An ended battle last updated within the end-screen window; `GET /battle` shows its end screen. |
| Sending out from the page | `SendOutPokemonController`, `SendOutPokemonRequest` (`combatantIndex`), `battle.isAwaitingSendOut` prop, `PokemonFaintedCard`, `SendOutSheet` | `POST /battle/send-out` from the team rail's "Send out" button (`SendOutSheet`, a bottom sheet, on phones); the index is the 0-based position in the player side's `combatants`. |
| Team rail | `player.team` prop (`BattleTeamMember`), `BattleTeamRail`, `BattleTeamRadioGroup` | The "Your team" card in two groups: "In battle" (the Pokémon on the field, a bordered row that can't be picked) and "Bench" (a radio group, nothing checked at first; the checked item is the one picked to switch to or send out); fainted ones are disabled. Below the three-column layout, a grid of 1 to 3 columns of the same rows. `BattleTeamRadioGroup` draws the bench items, also for the send-out choice; `TeamRailMemberBody` draws a row's name, ailment, level and HP, and `TeamRailGroup` a group's heading and 1 to 3 column list, in both rails. |
| Opponent's team rail | `opponent.team` prop (`isRevealed`), `OpponentTeamRail` | The trainer's team, read-only; gym leaders and the Elite Four show Pokémon not sent out yet as "Not sent out yet". Two groups, "In battle" and "Rest of the team"; shown on phones too. |
| Pokémon details | `PokemonDetailsButton` (the portrait button), `PokemonDetailsHoverCard` (wide screens), `PokemonDetailsSheet` (below the three-column layout), `PokemonDetails` (their shared content); team items' `types`, `moves`, `isShiny`, `boost`, `statBonuses` (`hp`, `attack`, `damageTaken`, from `StatsCalculator`) | Opened from a rail row's portrait: types, what the boost (and shine) does, and the four moves with type and power. The page shares whether it is below the three-column layout through `useBattleLayout`. |
| Switching from the page | The team rail's "Switch" button | Enabled when the checked Pokémon isn't the one in battle; no confirmation. |
| Battlefield | `BattlefieldCard`, `BattlefieldCombatantCard` | Both Pokémon in battle with their sprite, level and HP as numbers ("115 / 185"); fades out when the battle ends. |
| Battle header | `BattleHeader` | The battle page's title and description with the turn; a `sprite` slot for the trainer and a default slot for the Elite Four steps. |
| Running from the page | `ForfeitBattleController` | `POST /battle/forfeit`. |
| End screen | `result` prop (`experienceGains` with `isFromExperienceShare` and `isAtMaxLevel`), `BattleResultCard` | The result card that replaces the battlefield once the battle has ended: title, "Your rewards", "XP gained" rows, buttons. |
| More options | `BattleOptionsCard` | The card under the moves with Throw ball and Run (wild) or Forfeit (every other battle). |
| Battle scene | `BattleScene` enum (`fromBattleType()`), `battle.scene` prop, `BattleSceneBackground` | The SVG background of the battlefield card, picked from the battle type for now. |
| Taking a turn from the page | `TakeTurnController`, `TakeTurnRequest` (`moveSlot`) | `POST /battle/turn`; the slot is the move's position (1–4) in the active combatant's `moveIds`. |
| Battle sprites | `Species::getDisplayFrontSprite()` (opponent), `getDisplayBackSprite()` (player) | The back sprite falls back to the front one when the species has none. |
| Faint | `isFainted()` | `currentHp` is 0. |
| Send out | `SendOutPokemonAction` | Picking the next Pokémon after a faint. Free. |
| Switch | `SwitchPokemonAction`, `SwitchPokemonController` (`POST /battle/switch`, `combatantIndex`), `InvalidSwitchException` | Changing the Pokémon in battle on the player's turn. Uses the turn. Checked by the `EnsureSwitchIsAllowed` pipe, done by `SwitchPlayerPokemon`. |
| Opponent's half of a turn | The turn pipes with only the opponent acting; `TurnData::isUsingMove()` | The opponent's move, end-of-turn damage and fainting; shared by moves, switches and ball throws. A `TurnData` without a `moveSlot` lets only the opponent act. |
| Run / Forfeit | `ForfeitBattleAction`, `BattleStatus::FORFEITED` | The UI says "Run" in wild battles and "Forfeit" in every other battle. Counts as a loss. |
| Battle ended | `EndBattleAction`, `BattleEnded` event | The one place a battle ends; `isWin` for won and caught battles. |
| Earned XP | `ExperienceGain` (`combatantIndex`, `earnedExperience`, `levelBefore`, `levelAfter`, `isFromExperienceShare`, `isAtMaxLevel`) in `BattleState::$experienceGains` | Each player combatant's result, saved when the battle ends and shown on the end screen. |
| Earned XP per combatant | `EarnedExperienceCalculator::earnedByCombatant()` | The XP each player combatant that entered the field earned in a battle. |
| XP for one defeated Pokémon | `ExperienceCalculator::experienceForDefeating()` (`App\Pokemon\Mechanics`) | Spec 1's formula. |
| Paying XP | `AwardExperienceAction` | Adds XP to a Pokémon and levels it up, up to level 100. |
| Levelling up | `PokemonLevelledUp` event | Dispatched by `AwardExperienceAction` when the level goes up. |
| Evolution requirement | `EvolutionRequirement` enum (`GENDER`, `LEVEL`, `ITEM`), `EvolutionRequirementChecker::check()` | The first unmet requirement of a `SpeciesEvolution`, or null. `reason($evolution)` words it ("Needs a Water Stone") for the Evolve dialog and `EvolutionNotAllowedException`. |
| Evolving | `EvolvePokemonAction`, `EvolutionNotOfSpeciesException`, `PokemonEvolved` event (`isMega`) | Changes the species, uses up the evolution item and adds the new base moves. |
| Knocked out by | `Combatant::$knockedOutBy` | The index of the player combatant credited with an opponent's knockout (`CreditOpponentKnockout`). |
| First mover | `firstMoverChance` | Percentage chance (0–100) to act first this turn. |
| Area | `Area` enum, `Area::fromType()` | The 9 places to explore (`Area::FOREST`). `fromType()` gives the one area a type belongs to. |
| Area species | `AreaSpeciesQuery` (`App\Exploration\Queries`) | The species that can appear in an area: one of its types and a wild level range. |
| Explore / Keep exploring | `ExploreAction` | Both roll a new encounter. |
| Encounter | `Encounter` model, `EncounterKind` (`POKEMON`, `TRAINER`) | What waits for the player after exploring: one wild Pokémon, or a generated trainer. |
| Battle the encounter | `BattleEncounterAction`, `NoEncounterException` | Starts a wild battle (or a `TRAINER` battle for a trainer encounter) against the stored encounter and deletes it. A wild battle's area is `BattleState::$area`. |
| Exploring from the page | `ExploreController` (`index`, `show`), `ExploreAreaController`, `BattleEncounterController`, `ExploreIndexPageProps`, `ExploreShowPageProps`, `AreaCard`, `EncounterCard`, `AreaSpeciesDialog` (`areaSpecies` optional prop) | `GET /explore`, `GET /explore/{area}`, `POST /explore/{area}` (Explore and Keep exploring), `POST /explore/battle`. `isBattleInProgress` shows the "You're in a battle" state on both pages. |
| Encounter roll | `EncounterRoller::roll()`, `rollEvolutionStage()` | Picks the wild Pokémon for one explore from an area's species. |
| Trainer encounter | `EncounterRoller::rollsTrainer()`, `rollTrainer()`, `RolledTrainer`, `EncounterTrainerTeam`, `EncounterTrainerPokemon`, `TrainerEncounterCard`, `config/trainers.php` | A generated trainer met while exploring (`game.exploration.trainer_chance`), with 1–3 Pokémon rolled like wild encounters. |
| Wild level range | `wild_min_level`, `wild_max_level` | Null when a species never appears in the wild. Stored per species in the species data files and saved by `SpeciesSeeder`. |
| Evolution stage | `evolution_stage`, `EvolutionStageCalculator::evolutionStage()` | 1 = unevolved, 2, 3. Babies don't count. Saved by `SpeciesEvolutionStageSeeder`. |
| Catch chance | `CatchChanceCalculator` | Percentage, 0–100. |
| Catch rate | `catch_rate` (Species column), `getCatchRatePercentage()`, `isFoundInTheWild()` | 3–255, as in the main games; ÷ 255 gives the base catch chance. Null for species never in the wild. |
| Ball multiplier | `BallMultiplierCalculator`, `catch_rate` (Poké Ball column), `CatchContext`, `CatchContextBuilder` | The column holds the multiplier when no condition applies; `CatchContext` holds what the conditions read (turn, area, night, both Pokémon, the wild ailment). `CatchContextBuilder::build()` loads it from a battle for `ThrowBallAction` and the battle page's ball picker. A ball is boosted when its multiplier right now is above its `catch_rate`. |
| Throw ball | `ThrowBallAction`, `ThrowBallController` (`battle.web.throw-ball`), `BattleState::$caughtPokemonId` (stored as `caught_pokemon_id`) | A catch saves the new Pokémon's id in the battle state, so the end screen can say which ball caught it and whether it went to the party or the Box. |
| Starter | `starter` | The Pokémon chosen at registration. |
| Ultra Beast | `is_ultra_beast`, `SpeciesTrait::ULTRA_BEAST` / `PokemonTrait::ULTRA_BEAST` (`ultra-beast`) | |
| Money / Pokédollars (₽) | `money` (users column), `MoneyAmount` (Vue) | Never "coins", "cash" or "balance". |
| Add and spend money | `AddMoneyAction`, `SpendMoneyAction`, `NotEnoughMoneyException`, `game.economy.starting_money` | Both are one atomic update on the user's row. Spending more than the player has is refused. New players start with ₽ 2,000. |
| Add items to the inventory | `AddInventoryItemAction`, `InventoryStackFullException`, `game.inventory.max_stack` | Creates or grows the player's stack of an item, up to 9,999. `RemoveInventoryItemAction` takes items away. |
| Price | `price` | Null means earned only: never sold. |
| TM price | `TmPriceCalculator`, `game.shop.tm_prices` | By the move's power; null for Z-Move and Dynamax TMs. |
| Buy | `BuyItemAction`, `ItemNotForSaleException`, `BuyItemController`, `BuyItemRequest`, `ShopItemBuyForm` | Spends the money and adds the items in one transaction. |
| Confirm a big purchase | `game.shop.confirm_purchase_over`, `confirmPurchaseOver` | Purchases over ₽ 10,000 ask first. |
| Item name for a quantity | `ItemHelper::name($item, $quantity)`, `pluralName` | "10 Ultra Balls"; a TM keeps its name ("TM 395 Ice Beam"). |
| Sell back | `SellItemAction`, `ItemNotSellableException`, `sell_back_ratio` | Half the price. |
| Shop price | `ItemPriceCalculator` | A TM's price from `TmPriceCalculator`, any other item's `price`. |
| Incubator price | `IncubatorPriceCalculator`, `game.incubation.price_step`, `nextIncubatorPrice` | ₽ 5,000 x incubators already bought; the first is free. |
| Today's TMs | `TmRotation`, `GetTodaysTmRotationAction`, `game.shop.daily_tm_count` | The 10 TMs for sale today. |
| Shop page | `ShopController`, `ShopIndexPageProps`, `pokeballs`, `evolutionItems`, `tms`, `ownedQuantity`, `ShopTabs`, `ShopItemRow` | Lists what the Shop sells, with how many of each the player owns. |
| Inventory page | `InventoryController`, `InventoryIndexPageProps`, `boostStones`, `keyItems`, `InventoryItemTile`, `InventoryItemDialog`, `Move::tmDescription()` | Lists everything the player owns, by group. |
| Request running | `useIsRequestRunning()` (`resources/js/shared/composables/`) | True while any normal Inertia visit runs (not prefetches, polls or other async visits). Buttons that send a request disable on it, so a second click can't cut off the first visit and lose its response or toast. |
| Tab in the URL | `useTabInUrl()` | Keeps a page's chosen tab in `?tab=` so it survives a reload. |
| TM | `InventoryItemType::TM`, `tm_code`, `Move::tmName()`, `Move::tmSprite()` | An inventory item whose item is a `Move`. Shown as "TM 395 Ice Beam" with a disc in the move's type colour. |
| Special item | `SpecialItem`, `SpecialItemCategory` | Boost stones and key items. |
| Boost stone | `boost-stone` (special item slug) | |
| Key item | `SpecialItemCategory::KEY_ITEM` | Items that are switched on, like the XP Share (`xp-share`). |
| Earned only | price is `null` | Cannot be bought or sold to the shop; can be traded. |
| Lock | `is_locked`, `SetPokemonLockAction`, `pokemon.web.lock`, `SetPokemonLockController`, `SetPokemonLockRequest` (`isLocked`) | Locked Pokémon can't be released or traded. |
| Pokémon page | `pokemon.web.box.show`, `BoxController@show`, `BoxShowPageProps` (page `Pokemon::Box/Show`), `evolutionOptions`, `boostStones.failureChance` | One owned Pokémon's page, at `/your-pokemon/{pokemon}`; owner only. |
| Pokémon page parts | `PokemonHero`, `PokemonActions`, `PokemonStatsDialog`, `PokemonMovesCard`, `PokemonMoveSlot`, `PokemonKnownMoveTile`, `PokemonMoveMeta`, `PokemonSwapMoveDialog`, `PokemonTeachTmDialog`, `PokemonBoostDialog`, `PokemonBoostResult`, `PokemonEvolveDialog`, `PokemonEvolveConfirmation`, `PokemonAddToPartyButton`, `PokemonRemoveFromPartyButton`, `PokemonLockDialog`, `PokemonReleaseDialog` | The Pokémon page's header, action buttons, stats dialog, moves card and their dialogs. |
| Active move slots (client) | `useActiveMoves()`, `withMoveInSlot`, `withActiveMovesInOrder`, `toActiveMoves`, `ActiveMoveSlot` | Client copy of the slot rules, used for optimistic updates on the Pokémon page. |
| Move list filters | `useMoveFilters()`, `PokemonMoveFilters`, `MoveSortOrder` (`name` / `power`), `compareMovesByPower` | Sort and type filter shared by the known moves and the Swap dialog. |
| Choice card | `AppChoiceCard` (`value`, `disabled`, `invalid`, `#leading` slot) | One option of a single-choice `RadioGroup`, drawn as a bordered card with a hidden radio: the whole card picks it. Every choice list uses it so the states look the same: a muted hover, a thicker primary border (`border-primary` plus `inset-ring-1`) and a light primary tint when checked, faded when disabled, a red border when invalid. The `#leading` slot sits outside the clickable label, for buttons such as `PokemonDetailsButton`. The consumer passes the test ID (`moves-card__move-1-radio`), which lands on the card with its `data-state`. |
| Filter chip row | `AppFilterChipGroup` (`options`, `v-model` value or `null`, `label`, `visibleLabel`, `allLabel`, `testIdPrefix`) | Single-choice row of toggle chips; `allLabel` adds a first chip that clears the choice. Test IDs are `{testIdPrefix}-{value}-button` and `{testIdPrefix}-all-button`. Type rows get their options from `toPokemonTypeOptions(types)` (`resources/js/shared/lib/utils.ts`): the distinct types given, in Pokédex type order, labelled. |
| Party changes | `AddToPartyAction`, `RemoveFromPartyAction`, `SwapPartyPokemonAction`, `PartyFullException`, `PartyCannotBeEmptyException`, `PokemonAlreadyInPartyException`, `PokemonNotInPartyException` | Move a Pokémon between the party and the Box; refused during a battle. |
| Party changes from the page | `pokemon.web.party.add` / `.remove` / `.swap`, `AddToPartyController`, `RemoveFromPartyController`, `SwapPartyPokemonController`, `SwapPartyPokemonRequest` (`leavingPokemonId`), `PartySwapDialog`, `PartyRemoveDialog`, `useAddToParty()`, `PartyMember`, `party` / `maxPartySize` (Pokémon page and Box props) | Add, remove or swap from the Pokémon page or a Box card; `PartySwapDialog` picks who leaves a full party, `PartyRemoveDialog` confirms a removal. |
| Release | `ReleasePokemonAction`, `PokemonLockedException`, `pokemon.web.release`, `ReleasePokemonController` | Permanent; gives nothing back. Redirects to the Box. |
| Teach a TM | `TeachTmAction`, `MoveAlreadyKnownException`, `TmRequirementNotMetException`, `TeachTmController`, `TeachTmRequest` | Adds a move to the known moves; the TM is used up. |
| Active move changes | `SetActiveMoveController`, `SetActiveMoveRequest`, `ReorderActiveMovesAction`, `ReorderActiveMovesController`, `ReorderActiveMovesRequest` | Put a known move in a slot, or save the active moves in a new order. |
| Boost failure chance | `BoostStoneCalculator::failureChance()` | Percentage (0–100) for the next stone. |
| Boost stone roll | `BoostStoneRoller::roll()` | Whether the next stone works (`true` = success). |
| Use boost stones | `UseBoostStonesAction`, `MaxBoostReachedException`, `UseBoostStonesController`, `UseBoostStonesRequest`, `boostResult` (flash) | Uses stones one at a time until a limit, a target boost or +100. |
| Boost result | `BoostResult` | Stones used, successes, failures, boost before and after. |
| Evolution option | a `SpeciesEvolution` plus `isAllowed` (no unmet `EvolutionRequirement`); `evolutionOptions[].species.displayName` | Shown in the Evolve dialog with its requirement; disabled when not allowed. |
| Evolve from the page | `pokemon.web.evolve`, `EvolvePokemonController`, `EvolvePokemonRequest` (`speciesEvolutionId`), `PokemonEvolveDialog` | Options step, then a confirmation step; a toast after evolving. |
| Evolution requirement text | `EvolutionRequirementText` (`resources/js/shared/components/game/`) | "at level 36 using [sprite] Water Stone (♂ only)"; used by the Pokédex `EvolutionChainCard` and `PokemonEvolveDialog`. |
| Party size limit | `game.user.max_party_size` | 6. |
| Daily mission / achievement | `UserMission` with `MissionKind::DAILY` / `ACHIEVEMENT` | One row per player per mission. |
| Mission goal | `MissionGoal` | What a mission counts (`CATCH_POKEMON_OF_TYPE`). |
| Streak bonus | `UserMission` with `MissionKind::STREAK_BONUS` and `MissionGoal::KEEP_DAILY_STREAK`, `game.missions.streak_bonus_reward` | Created already completed every 7 streak days; claimed like any mission. |
| Daily template | `missions.daily_templates`, `DailyMissionRoller`, `NewDailyMission` | A template ("Catch {target} {type} Pokémon") rolled into a concrete daily mission with a `description`. |
| Progress / target | `progress`, `target` | "3 / 5". |
| Advance progress | `AdvanceMissionsAction`, `MissionGoalChecker`, `AdvanceMissionsOn{Event}` listeners | An event adds to every open mission whose goal and parameters fit; reach goals keep the highest value. |
| Catch source | `CatchSource` (`WILD`, `EGG`) on `PokemonCaught` | Wild catches count for "Catch" goals, egg catches for "Hatch eggs". |
| Something to claim | `ClaimableMissionsQuery`, shared prop `missions.claimableCount`, `AppNavLink` `dotLabel` | Finished, unclaimed missions the player can see (achievements, streak bonuses, today's dailies); drives the dot on "Missions". |
| Missions page | `missions.web.index`, `missions.web.claim`, `missions.web.reroll`, `MissionsController`, `ClaimMissionController`, `RerollDailyMissionController`, `MissionsIndexPageProps`, `MissionRewardDescriber`, `MissionsTabs`, `MissionCard`, `MissionAchievementGroup`, `MissionAchievementRow`, `MissionClaimButton`, `MissionRerollButton`, `MissionRewardList`, `MissionStreakCard`, `MissionsAllDoneCard`, `MissionResetCountdown` | Two tabs: Daily (today's dailies, any unclaimed streak bonus, the streak and the time until the reset) and Achievements (grouped by category, claimed last). |
| Claim | `ClaimMissionAction`, `claimed_at`, `MissionNotClaimableException` | Pressing Claim gives the reward. |
| Reroll | `RerollDailyMissionAction`, `last_reroll_on`, `DailyMissionRoller::rollReplacement()`, `RerollAlreadyUsedException`, `MissionNotRerollableException` | One per day. |
| Streak | `mission_streak`, `streak_last_completed_on`, `MissionStreakCalculator`, `game.missions.streak_bonus_every` | Days in a row with all 3 dailies done. |
| Achievement (definition) | `Achievement`, `AchievementSeeder`, `achievements.json` | The hand-written list; each player's progress is a `UserMission` row pointing at it. |
| Reward | `MissionReward`, `GrantRewardAction`, `RewardRoller`, `RewardOverflowException` | Money plus items; random items are rolled when the reward is given, and a reward that does not fit the stacks is refused unless the overflow is accepted. |
| Reward item | `MissionRewardItem` (`itemType` + `slug`, or `randomPool`), `RewardItemPool` | One item of a reward, or a random pick from a pool (`normal-tm`, `mega-stone`, `z-move-tm`, `dynamax-tm`). |
| XP Share | `xp-share` (key item), `is_xp_share_enabled`, `SetXpShareAction`, `inventory.web.xp-share`, `EarnedExperienceCalculator::sharedByCombatant()`, `XpShareSwitch` | Party Pokémon that never came out get half the formula's XP, without the knockout bonus; never in the Battle Tower. |
| Trainer (NPC) | `Trainer`, `TrainerRole`, `TrainerSeeder`, `trainers.json` | Hand-made trainers, gym leaders, Elite Four, Champions. Not the player ("original trainer" is a player). |
| Trainer's team | `team()`, `TrainerPokemon` (`trainer_pokemon` table) | A trainer's Pokémon in order (`position` 1–6), with `level`, `boost`, `is_shiny`, `gender` and `move_slugs`. |
| Trainer battle | `StartTrainerBattleAction`, `OpponentPokemon`, `SendOutNextOpponent`, `BattleState::$trainerId` / `$trainerName` / `$healsAfter`, `BattleEnded::$trainerId` | A battle against an NPC team (trainer, gym, Elite Four, Battle Tower); the opponent sends out its next Pokémon in team order after a faint. |
| Challenge a trainer | `ChallengeTrainerAction`, `TrainerNotChallengeableException` | Start a battle against a hand-made `TRAINER`; gym leaders, the Elite Four and Champions are challenged elsewhere. |
| Trainer victory | `TrainerVictory` (`trainer_victories`: `wins`, `first_won_at`), `PayOutOnBattleEnded` | A player's wins against one trainer; the listener pays the reduced payout and records the win. |
| Trainer category | `TrainerCategory` | Townsfolk, Outdoors, Water, Fighters, Mystics, Experts; the Trainers page tabs. Only for the `TRAINER` role. |
| Gyms page | `/gyms?region=`, `GymsController`, `GymsIndexPageProps`, `GymsRegionTabs`, `GymBadgeCase`, `GymBadgeTile`, `GymBadge`, `GymChallengeDialog`, `GymTeamPicker`, `GymFewerPokemonDialog`, `EliteFourCard` | The badge case per region, with each gym's leader, team and Challenge, and the Elite Four below. |
| Trainers page | `/trainers`, `TrainersController`, `TrainersIndexPageProps`, `ChallengeTrainerController`, `TrainersTabs`, `TrainerRow`, `TrainerTeamDialog`, `TrainerChallengeButton` | The list of hand-made trainers by category, with each team and a Battle button. |
| Estimated payout | `estimatedPayout` | The payout shown on the Trainers page for the current party; the real one uses the Pokémon that came onto the field. |
| Battle in progress notice | `BattleInProgressNotice` (`description`) | The card that links back to an ongoing battle on pages that start one. |
| Trainer class | `trainer_class` | "Hiker", "Ace Trainer", "Gym Leader". |
| Region | `Region` enum (`label()`, `generation()`) | Kanto … Paldea. |
| Badge | a `TrainerVictory` against a gym leader, `badge_name`, `BadgesQuery`, `BadgeEarned` (`regionBadgeCount`), `AdvanceMissionsOnBadgeEarned` | Earned on the first win against a leader; rematches pay but give no new badge. |
| Challenge a gym | `ChallengeGymAction`, `NotAGymLeaderException`, `GymTeamSizeException`, `GymPokemonNotInPartyException`, `ChallengeGymRequest`, `ChallengeGymController` | A `GYM` battle with 1 to as many party Pokémon as the leader brings, in the chosen order. |
| Payout | `payout`, `TrainerPayoutCalculator::payout()`, `fullExplorePayout()`, `BattleState::$trainerPayout`, `game.trainers.min_payout_ratio`, `explore_payout_per_level` | Full money for beating a trainer; reduced when the player outlevels it, never below 10%. A trainer met while exploring pays ₽ 100 per level of its team's average level. |
| Trainer team roll | `TrainerTeamRoller::roll()` | A random NPC team from given species, levels and boost, with base moves (Battle Tower). |
| Elite Four run | `EliteFourRun` (`stage` 1–5, `status` `EliteFourRunStatus`, `battle_id`, `champion_prize`), `StartEliteFourRunAction`, `ContinueEliteFourRunAction`, `AdvanceEliteFourRunOnBattleEnded`, `EliteFourOpponentQuery`, `BadgesMissingException`, `EliteFourRunAlreadyActiveException`, `EliteFourRunNotActiveException`, `EliteFourCard`, `eliteFourRun` (battle page prop) | Stage 5 is the Champion. `battle_id` is the run's latest battle. |
| Champion win | `ChampionDefeated` (`isFirstWin`), `game.trainers.champion_prize`, `AdvanceMissionsOnChampionDefeated` | The prize is paid on the first win only. |
| Record a trainer victory | `RecordTrainerVictoryAction` (returns whether it is the first win) | |
| Battle Tower run | `TowerRun` (`status` `TowerRunStatus`, `floor`, `team`, `battle_id`, `battle_points_earned`), `StartTowerRunAction`, `ClimbTowerFloorAction`, `QuitTowerRunAction`, `EndTowerRunAction`, `AdvanceTowerRunOnBattleEnded`, `ActiveTowerRunQuery`, `TowerRunAlreadyActiveException`, `TowerRunNotActiveException`, `TowerBattleOngoingException` | `floor` is the next floor to fight. |
| Tower team (frozen copy) | `TowerTeam`, `TowerTeamMember` (`savedExperience`), `AsTowerTeam`, `game.battle_tower.player_team_size` | The 6 Pokémon as they were when the run started, with HP and saved-up XP. |
| Tower hold | `PokemonInTowerRunException`, `pokemon.isInTowerRun` | A Pokémon in an active run can't be released, evolved or traded. |
| Tower trainer | `TowerOpponentRoller::rollTrainerName()` | "Tower Trainer {name}". |
| Battle Tower page | `battle-tower.web.index`, `BattleTowerController`, `BattleTowerIndexPageProps` (`activeRun`, `endedRun`, `boxPokemon`), `TowerLobbyCard`, `TowerTeamPickerDialog`, `TowerRunCard`, `TowerRunSummaryCard`, `TowerQuitButton`, `useTowerTeamReorder` | Lobby, run screen and run-over summary. |
| Trainer battle display | `BattleShowPageProps` `trainer` (`shortName`, `description`), `towerRun`, `eliteFourRun.steps`, `result.money`, `result.badge`, `EliteFourSteps`, `BattleResultRewards`, `TrainerAvatar` | How the battle page shows trainer, gym, Elite Four and Tower battles. |
| Battle payout | `TrainerPayoutCalculator::battlePayout()` | The money a won trainer or gym battle pays, from its state. |
| Earlier Tower runs | `EarlierTowerRunsQuery` | Runs a player started before a given run; decides "New best floor!". |
| Run-over summary | `endedRun`, `TowerTeamMember::$paidFromLevel` / `$paidToLevel`, `game.battle_tower.run_summary_minutes` | XP and level-ups paid when the run ended. |
| Checkpoint | `TowerFloorCalculator::isCheckpoint()`, `nextCheckpoint()` | Full heal; floors 10, 25, 45, 70, 100… |
| Tower floor rules | `TowerFloorCalculator` (`opponentLevel()`, `opponentBoost()`, `teamSize()`, `battlePoints()`, `allowsLegendaries()`), `game.battle_tower.*` | Opponent strength, team size and Battle Points for a floor. |
| Battle Points | `battle_points` | Earned in the Tower. |
| Best floor | `best_tower_floor` | Highest floor won. |
| Listing | `TradeListing` (`open()`), `ListingStatus`, `User::tradeListings()` | A Pokémon put on the trade market. |
| Seller / offerer | `user_id` on the listing / on the offer | |
| Offer | `TradeOffer` (`pending()`, `pokemon()`, `items()`), `TradeOfferItem`, `OfferStatus`, `User::tradeOffers()` | Pokémon and items offered for a listing. |
| Looking for | `looking_for` | The seller's free-text wish, up to 200 characters. |
| Listing fee | `fee`, `game.trading.listing_fee` | ₽ 500, refunded on expiry. |
| List a Pokémon | `CreateListingAction` | Spends the fee and puts the Pokémon on hold in a new listing. |
| Tradeable check | `TradeabilityChecker`, `UntradeableReason`, `PokemonNotTradeableException` | Whether a Pokémon can be listed or offered, and why not. |
| Make an offer | `MakeOfferAction`, `OfferedItem` | Puts the offered Pokémon on hold and sets the items aside. |
| Release an offer | `ReleaseOfferAction`, `WithdrawOfferAction`, `DeclineOfferAction` | Gives an offer's Pokémon and items back and closes it. |
| Accept an offer | `AcceptOfferAction`, `TradeCompleted`, `TradeBoxFullException`, `AdvanceMissionsOnTradeCompleted` | Swaps the Pokémon, moves the items and declines the other offers. |
| Cancel / expire a listing | `CancelListingAction`, `ExpireListingAction`, `ExpiredOpenListingsQuery`, `trading:expire-listings` (`ExpireListingsCommand`) | Ends a listing without a trade; expiry refunds the fee. |
| Trade Pokémon details | `PokemonDetailsHelper::toProp()` (`PokemonDetailsProp`), TS `PokemonDetails`, `PokemonDetailsDialog`, `PokemonDetailsMoveChip` | Everything about a Pokémon in a trade, read-only. Not the battle page's `PokemonDetails` component. |
| Trade market | `TradeMarketController`, `TradeMarketIndexPageProps`, `SearchTradeListingsFilters`, `SearchTradeListingsQuery`, `RecentTradesQuery`, `TradeListing::acceptedOffer()`, `TradeListingCard`, `RecentTradesCard` | Browse open listings and recent public trades. |
| New listing | `CreateListingController` (`trading.web.listings.store`), `CreateListingRequest`, `TradeCandidatesQuery`, `TradeCandidateDescriber`, `listablePokemon`, `untradeableReason`, `UntradeableReason::label()`, `listingRules`, `TradeListingPickerDialog`, `TradeListingDetailsDialog`, `PokemonToList` | Choose a tradeable Pokémon, then add "Looking for" and pay the fee. |
| Listing page and offers | `TradeListingController` (`trading.web.listings.show`, `trading.web.listings.destroy`), `TradeListingShowPageProps`, `MakeOfferController` + `MakeOfferRequest` (`trading.web.offers.store`), `WithdrawOfferController` (`trading.web.offers.destroy`), `AcceptOfferController`, `DeclineOfferController`, `offerablePokemon`, `offerableItems`, `canMakeOffer`, `pendingOfferCount`, `TradeOfferDialog`, `TradeOfferCard`, `TradeOfferAcceptDialog`, `TradeListingCancelDialog` | See a listing, make or withdraw an offer, and accept, decline or cancel as the seller. |
| My trades | `MyTradesController` (`trading.web.mine`, `?tab=listings\|offers\|history`), `MyTradesIndexPageProps`, `TradeHistoryDescriber`, `TradeOfferDescriber`, `TradeStatusBadge`, `MyListingList`, `MyOfferList`, `TradeHistoryList` | A player's open listings, pending offers and finished trades. |
| Unique player name | `users_name_lower_unique` (index on `lower(name)`), `StoreRegistrationRequest::ensureNameIsFree()` | A name is unique ignoring case and uses only A–Z, 0–9, spaces, `-` and `_`. |
| Latest captures feed | `CaptureFeedEntry` (`capture_feed_entries`: `level`, `is_shiny`, `source`), `NotableCaptureChecker::isNotable()`, `RecordCaptureOnPokemonCaught`, `LatestCapturesQuery`, `game.social.notable_level` | Notable catches and hatches (shiny, legendary, mythical or level 60+), saved as caught. |
| Player profile data | `PlayerProfileDescriber::describe()` (`pokedexCount`, `speciesCount`, `shinyCount`, `bestTowerFloor`, `regions`, `listings`), `TradeListingCardDescriber` | What a profile shows. |
| Profile page | `PlayerController` (`social.web.players.show`), `PlayerShowPageProps`, `PlayerHeaderCard`, `PlayerStatGrid`, `PlayerBadgesCard`, `PlayerListingGrid`, `PlayerNameLink`, `nameInitials()` | A player's public profile, opened from any linked player name. |
| Player search | `SearchPlayersQuery`, `PlayersIndexPageProps` (`social.web.players.index`), `PlayerSearchInput`, `PlayerList` | Finds players by part of their name; newest first without a search. |
| Trade from the Pokémon page | `ListingAvailabilityDescriber` (`openListingId`, `unlistableReason`, `rules`), `PokemonTradeButton` | Lists a Pokémon from its own page, or links to its open listing. |
| On trade hold | `is_on_trade_hold`, `isOnTradeHold`, `Pokemon::tradeable()`, `PokemonFactory::onTradeHold()`, `PokemonOnTradeHoldException`, `ensurePokemonIsNotOnTradeHold()`, `PokemonTradeHoldButton` | The Pokémon is in a listing or offer and can't be used. |
| Accept / decline / withdraw / cancel / expire | `AcceptOfferAction`, `DeclineOfferAction`, `WithdrawOfferAction`, `CancelListingAction`, `ExpireListingAction` | |
| Notification | Laravel database notifications, `Shared\Base\GameNotification`, `App\Trading\Notifications\*` (`OfferReceived`, `OfferAccepted`, `OfferDeclined`, `ListingTraded`, `ListingExpired`), `NotificationBell`, `notifications.unreadCount`, `MarkAllNotificationsAsReadAction` | Shown under the bell. |
| Player / profile | `User`, `PlayerProfileQuery`, `/players/{user}` | Another person playing. Not an NPC trainer. |
| Latest captures | `CaptureFeedEntry`, `LatestCapturesQuery` | Notable catches and hatches, recorded at catch time. |
| Notable capture | `NotableCaptureChecker` | Shiny, legendary, mythical or level 60+. |
| Waiting for you | `WaitingItemsDescriber`, `WaitingItemKind`, `WaitingForYouCard` | Dashboard section: things the player can act on now. |
| Dashboard | `DashboardPageProps`, `DailyMissionsCard`, `LatestCapturesCard` (`CaptureFeedDescriber`), `RecentTradesCard` (`RecentTradeDescriber`, `RecentTradeSentence`), `ShortcutList` | The home page. |
| Original trainer | `original_user_id` / `originalUser()` | Already in the code. |
| Party / Box | `in_party` / `inParty()`, `inBox()` | Already in the code. The Box page lists every owned Pokémon (party ones with an "In party" badge); `inBox()` still means "not in the party". |
| Display portrait | `Species::getDisplayPortrait($isShiny)`, `Pokemon::getDisplayPortrait()` | The shiny portrait for a shiny Pokémon, falling back to the regular one. |
| Party order | `party_position` (1–6), `inPartyOrder()`, `ReorderPartyAction`, `PartyOrderMismatchException`, `usePartyOrder` | The sending-out order; the first one leads. `inPartyOrder()` lists the party in that order; `inParty()` only filters. |
| Tower team order | `ReorderTowerTeamAction` | The run's own sending-out order. |
| Quit the Elite Four | `QuitEliteFourRunAction`, status `QUIT` on `EliteFourRun`, `EliteFourBattleOngoingException`, `EliteFourQuitButton` | Between battles only. |
| Champion prize | `game.trainers.champion_prize` | ₽ 30,000 for beating a region's Champion the first time. |

## Naming recipes

| Kind of thing | Recipe | Examples |
| --- | --- | --- |
| Action (does one thing, may write to the database) | `{Verb}{Noun}Action`, method `handle()` | `StartWildBattleAction`, `TakeTurnAction`, `EvolvePokemonAction` |
| Mechanics: pure math, no randomness | `{Noun}Calculator` in `{Domain}/Mechanics/` | `StatsCalculator`, `DamageCalculator`, `TurnOrderCalculator` |
| Mechanics: rolls dice through `RandomHelper` | `{Noun}Roller` in `{Domain}/Mechanics/` | `MoveOutcomeRoller`, `StatusEffectRoller` |
| Data passed through a pipeline | `{Noun}Data` in `{Domain}/Data/` | `TurnData`, `TurnActionData` |
| Pipeline step | What it does, in `{Domain}/Pipes/{Pipeline}/` | `RollTurnOrder`, `DealHits` |
| Mechanics: answers "is this allowed?" | `{Noun}Checker`, usually returns `null` or a reason string (a bool is fine for a plain yes or no) | `EvolutionRequirementChecker` |
| Result of a mechanic | Value object `{Noun}` or `{Noun}Result` in `{Domain}/ValueObjects`, or `Shared/ValueObjects` when it is stored in a database column or used by more than one domain | `MoveOutcome`, `MoveHit` |
| Exception | `{What went wrong}Exception` | `BattleAlreadyInProgressException`, `MoveNotKnownException` |
| Event (task 0.4) | Past tense: `{Noun}{Verb in past tense}` | `PokemonCaught`, `BattleEnded` |
| Enum | Singular noun, cases `UPPER_SNAKE_CASE`, in `Shared/Enums` when stored in a database column or used by more than one domain, otherwise in `{Domain}/Enums` | `BattleStatus::ONGOING`, `ActionBlocker::ASLEEP` |
| Boolean | `is…`, `has…`, `can…` | `isFainted`, `hasEnteredField`, `canEvolve` |
| Method returning a number | The noun, no `get` prefix | `maxHp()`, `firstMoverChance()` |
| Method computing something from inputs | `calculate()` on a Calculator, `roll()` on a Roller, `check()` on a Checker, or a name saying what it returns when a class has several | `failureChance()`, `isCheckpoint()` |
| Config key | `game.{area}.{snake_case}` in `config/game.php`; every key has a short comment saying what it controls in the game, not a formula | `game.battle.stab_multiplier` |
| Chance | `{noun}_chance` (config, column) or `{noun}Chance()` (method), always a percentage from 0 to 100, never a 0.0–1.0 fraction or "1 in N" odds; `RandomHelper::chance()` takes it as is | `game.battle.critical_hit_chance` (6.25), `flinch_chance`, `failureChance()` |
| Migration | `{next number}_create_{table}_table.php`, for new tables only; until there is live data, new columns go into the table's existing `create_…` migration | `014_create_battles_table.php` |
| Test file | `{ClassName}Test.php`, mirrored folders | `tests/App/Battle/Unit/Mechanics/DamageCalculatorTest.php` |

## Rules of thumb

- Use the name from the spec, not a synonym. If the spec says "boost", the code says `boost`.
- Name by what something **is** in the game, not how it is stored: `activeMoves()`, not `movesWithSlot()`.
- When stuck, ask the AI for three options using this file, pick one and add it to the table.
