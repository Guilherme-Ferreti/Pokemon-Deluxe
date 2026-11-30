<template>
  <Card data-test="tower-run-card">
    <CardContent class="flex flex-col gap-4">
      <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-col gap-1">
          <span class="text-xs text-muted-foreground">Next floor</span>
          <strong
            class="text-5xl font-bold tabular-nums"
            data-test="tower-run-card__floor-indicator"
          >
            {{ run.floor.toLocaleString('en-US') }}
          </strong>
        </div>
        <div class="flex max-w-md min-w-0 flex-[1_1_16rem] flex-col gap-1.5">
          <span class="text-sm">{{ checkpointText }}</span>
          <Progress
            aria-label="Progress to the next checkpoint"
            :model-value="checkpointProgress"
          />
          <span class="text-xs text-muted-foreground tabular-nums">
            Opponents: Lv {{ run.opponentLevel
            }}<template v-if="run.opponentBoost > 0">
              +{{ run.opponentBoost }}</template
            >, {{ run.opponentTeamSize }} Pokémon · this run:
            {{ run.floorsClimbed.toLocaleString('en-US') }}
            {{ run.floorsClimbed === 1 ? 'floor' : 'floors' }},
            {{ run.battlePointsEarned.toLocaleString('en-US') }} Battle Points,
            XP paid when the run ends
          </span>
        </div>
      </div>
      <div class="flex flex-wrap items-baseline justify-between gap-2">
        <strong class="text-sm">Your team, in sending-out order</strong>
        <span
          class="text-xs text-muted-foreground"
          aria-live="polite"
        >
          <template v-if="run.isBattleOngoing">
            Finish your Tower battle to change the order.
          </template>
          <template v-else>
            The first Pokémon with HP left leads the next floor. Drag or use the
            arrows to change the order.
          </template>
        </span>
      </div>
      <ol
        class="grid grid-cols-1 gap-2 @2xl/main-content:grid-cols-2"
        aria-label="Your Tower team in sending-out order"
      >
        <TowerTeamSlot
          v-for="(member, index) in run.team"
          :key="member.pokemonId"
          :test-id="`tower-run-card__member-${index + 1}-item`"
          :name="member.name"
          :portrait="member.portrait"
          :is-shiny="member.isShiny"
          :position="index + 1"
          :is-last="index === run.team.length - 1"
          :is-lead="index === leadIndex"
          :is-fainted="member.currentHp === 0"
          :can-reorder="!run.isBattleOngoing"
          @move-earlier="moveMember(index, index - 1)"
          @move-later="moveMember(index, index + 1)"
          @drag-start="draggedIndex = index"
          @drag-end="draggedIndex = null"
          @drop="dropOn(index)"
        >
          <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <PokemonDisplayName
              class="text-sm font-semibold wrap-anywhere"
              :name="member.name"
              :gender="member.gender"
            />
            <span class="text-xs text-muted-foreground tabular-nums">
              Lv {{ member.level
              }}<template v-if="member.boost > 0">
                · +{{ member.boost }}</template
              >
            </span>
            <Badge v-if="index === leadIndex">Leads</Badge>
          </span>
          <span class="flex items-center gap-2">
            <HpProgress
              :percentage="(member.currentHp / member.maxHp) * 100"
              :label="`${member.name} HP`"
            />
            <span
              class="min-w-18 text-right text-xs text-muted-foreground tabular-nums"
            >
              <template v-if="member.currentHp === 0">Fainted</template>
              <template v-else>
                {{ member.currentHp }} / {{ member.maxHp }}
              </template>
            </span>
          </span>
        </TowerTeamSlot>
      </ol>
      <p class="text-xs text-muted-foreground">
        Your team as it was when the run started: levels, boosts and moves
        gained elsewhere count from your next run.
      </p>
      <div class="flex flex-wrap items-center gap-2">
        <Button
          v-if="run.isBattleOngoing"
          as-child
          size="lg"
        >
          <Link
            data-test="tower-run-card__back-to-battle-link"
            :href="route('battle.web.show')"
          >
            Back to the battle
          </Link>
        </Button>
        <Button
          v-else
          type="button"
          size="lg"
          data-test="tower-run-card__next-battle-button"
          :disabled="climbForm.processing"
          @click="climbForm.post(route('battle-tower.web.runs.climb'))"
        >
          Next battle
        </Button>
        <TowerQuitButton
          :floor="run.floor"
          :battle-points-earned="run.battlePointsEarned"
          :disabled="run.isBattleOngoing || climbForm.processing"
        />
      </div>
    </CardContent>
  </Card>
</template>

<script setup lang="ts">
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import HpProgress from '@/shared/components/game/HpProgress.vue';
import PokemonDisplayName from '@/shared/components/game/PokemonDisplayName.vue';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { Card, CardContent } from '@/shared/components/ui/card';
import { Progress } from '@/shared/components/ui/progress';
import { route } from '@/shared/types/helpers/route';
import { useTowerTeamReorder } from '../../../composables/useTowerTeamReorder';
import type {
  BattleTowerIndexPageProps,
  TowerActiveRun,
  TowerRunTeamMember,
} from '../../../types/page-props/BattleTowerIndexPageProps';
import TowerQuitButton from './TowerQuitButton.vue';
import TowerTeamSlot from './TowerTeamSlot.vue';

const page = usePage<BattleTowerIndexPageProps>();

const run = computed(() => page.props.activeRun as TowerActiveRun);

const climbForm = useForm({});

const leadIndex = computed(() =>
  run.value.team.findIndex((member) => member.currentHp > 0),
);

const isTopFloorBeforeCheckpoint = computed(
  () => run.value.nextCheckpoint > page.props.topFloor,
);

const checkpointText = computed(() =>
  isTopFloorBeforeCheckpoint.value
    ? `Top floor: ${page.props.topFloor.toLocaleString('en-US')}`
    : `Checkpoint at floor ${run.value.nextCheckpoint.toLocaleString('en-US')}: full heal`,
);

const checkpointProgress = computed(() => {
  const goal = isTopFloorBeforeCheckpoint.value
    ? page.props.topFloor
    : run.value.nextCheckpoint;
  const floorsInSegment = goal - run.value.previousCheckpoint;

  return (
    ((run.value.floorsClimbed - run.value.previousCheckpoint) /
      floorsInSegment) *
    100
  );
});

const reorderTeam = (reorderedTeam: TowerRunTeamMember[]) => {
  router
    .optimistic<BattleTowerIndexPageProps>(() => ({
      activeRun: { ...run.value, team: reorderedTeam },
    }))
    .post(
      route('battle-tower.web.runs.reorder'),
      { pokemonIds: reorderedTeam.map((member) => member.pokemonId) },
      { preserveScroll: true, only: ['activeRun'] },
    );
};

const { draggedIndex, moveMember, dropOn } = useTowerTeamReorder(
  () => run.value.team,
  reorderTeam,
);
</script>
