<template>
  <section
    v-if="rewards.length > 0"
    class="flex flex-col gap-2"
    aria-labelledby="battle-result-rewards-title"
    data-test="battle-result-rewards"
  >
    <h3
      id="battle-result-rewards-title"
      class="text-sm font-semibold"
    >
      Your rewards
    </h3>
    <ul class="flex flex-col gap-2">
      <li
        v-for="reward in rewards"
        :key="reward.key"
        class="flex items-center gap-3 rounded-lg border px-3 py-2.5"
        :data-test="`battle-result-rewards__${reward.key}-indicator`"
      >
        <component
          :is="reward.icon"
          class="size-6 shrink-0 text-muted-foreground"
          aria-hidden="true"
        />
        <span class="flex flex-col gap-0.5">
          <strong class="text-lg tabular-nums">{{ reward.title }}</strong>
          <span
            v-if="reward.note"
            class="text-xs text-muted-foreground"
          >
            {{ reward.note }}
          </span>
        </span>
      </li>
    </ul>
  </section>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import {
  IconAward,
  IconBuildingCastle,
  IconCoins,
  IconCrown,
} from '@tabler/icons-vue';
import type { Icon } from '@tabler/icons-vue';
import { computed } from 'vue';
import {
  BattleStatus,
  BattleType,
  EliteFourRunStatus,
} from '@/shared/types/enums';
import type { BattleShowPageProps } from '../../types/page-props/BattleShowPageProps';

type Reward = { key: string; icon: Icon; title: string; note: string | null };

const page = usePage<BattleShowPageProps>();

const formatNumber = (value: number) => value.toLocaleString('en-US');

const badgeReward = computed<Reward | null>(() => {
  const badge = page.props.result?.badge;

  if (!badge) {
    return null;
  }

  return {
    key: 'badge',
    icon: IconAward,
    title: badge.name,
    note: badge.isNew
      ? `${badge.regionLabel} badges ${badge.regionBadgeCount} / ${badge.regionGymCount}. The badge only comes the first time.`
      : `You already have it: the badge only comes the first time.`,
  };
});

const moneyReward = computed<Reward | null>(() => {
  const money = page.props.result?.money;

  if (!money) {
    return null;
  }

  let note: string | null = null;

  if (money.amount < money.fullAmount) {
    note = `Reduced from ₽ ${formatNumber(money.fullAmount)}: your team outlevels ${page.props.trainer?.shortName ?? 'your opponent'}.`;
  } else if (page.props.battle.type === BattleType.GYM) {
    note = 'Gyms pay on every win.';
  }

  return {
    key: 'money',
    icon: IconCoins,
    title: `+ ₽ ${formatNumber(money.amount)}`,
    note,
  };
});

const championReward = computed<Reward | null>(() => {
  const run = page.props.eliteFourRun;

  if (
    page.props.battle.status !== BattleStatus.WON ||
    run?.status !== EliteFourRunStatus.WON ||
    run.championPrize <= 0
  ) {
    return null;
  }

  return {
    key: 'champion-prize',
    icon: IconCrown,
    title: `+ ₽ ${formatNumber(run.championPrize)}`,
    note: 'Champion prize, paid for your first win only.',
  };
});

const battlePointsReward = computed<Reward | null>(() => {
  const run = page.props.towerRun;

  if (page.props.battle.status !== BattleStatus.WON || !run?.isRunActive) {
    return null;
  }

  return {
    key: 'battle-points',
    icon: IconBuildingCastle,
    title: `+ ${formatNumber(run.floorBattlePoints)} Battle ${run.floorBattlePoints === 1 ? 'Point' : 'Points'}`,
    note: `This run: ${formatNumber(run.floorsClimbed)} ${run.floorsClimbed === 1 ? 'floor' : 'floors'}, ${formatNumber(run.battlePointsEarned)} Battle Points.`,
  };
});

const rewards = computed(() =>
  [
    badgeReward.value,
    moneyReward.value,
    championReward.value,
    battlePointsReward.value,
  ].filter((reward): reward is Reward => reward !== null),
);
</script>
