<template>
  <header
    class="flex flex-wrap items-center justify-between gap-3"
    data-test="battle-header"
  >
    <Head :title="title" />
    <div class="flex items-center gap-3">
      <TrainerAvatar
        v-if="page.props.trainer"
        :trainer="{
          sprite: page.props.trainer.sprite,
          fullName: page.props.trainer.name,
        }"
      />
      <div class="flex flex-col gap-0.5">
        <h1
          class="text-2xl font-bold text-foreground"
          data-test="battle-header__title"
        >
          {{ title }}
        </h1>
        <p
          class="text-sm text-muted-foreground"
          data-test="battle-header__description"
        >
          {{ description }}
        </p>
      </div>
    </div>
    <EliteFourSteps
      v-if="page.props.eliteFourRun"
      :steps="page.props.eliteFourRun.steps"
    />
  </header>
</template>

<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import TrainerAvatar from '@/shared/components/game/TrainerAvatar.vue';
import { BattleStatus, BattleType } from '@/shared/types/enums';
import type { BattleShowPageProps } from '../../types/page-props/BattleShowPageProps';
import EliteFourSteps from './EliteFourSteps.vue';

const page = usePage<BattleShowPageProps>();

const shownTurn = computed(() =>
  page.props.battle.status === BattleStatus.ONGOING
    ? page.props.battle.turn
    : Math.max(1, page.props.battle.turn - 1),
);

const title = computed(() => {
  if (page.props.towerRun) {
    return `Battle Tower · Floor ${page.props.towerRun.floor.toLocaleString('en-US')}`;
  }

  return page.props.trainer?.name ?? 'Wild battle';
});

const description = computed(() =>
  page.props.battle.type === BattleType.WILD || !page.props.trainer
    ? `A wild ${page.props.opponent.name} appeared · Turn ${shownTurn.value}`
    : `${page.props.trainer.description} · Turn ${shownTurn.value}`,
);
</script>
