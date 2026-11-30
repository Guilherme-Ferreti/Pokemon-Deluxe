<template>
  <div
    :class="
      cn(
        'flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3',
        mission.isClaimed && 'opacity-55',
      )
    "
    :data-test="`mission-${mission.id}-row`"
  >
    <span class="min-w-40 flex-[1_1_200px] font-medium">
      {{ mission.description }}
    </span>
    <span
      v-if="mission.isClaimed"
      class="text-sm text-muted-foreground"
    >
      Claimed ✓ · {{ rewardSummary }}
    </span>
    <template v-else>
      <div class="flex flex-[1_1_200px] items-center gap-3">
        <Progress
          class="flex-1"
          :model-value="(mission.progress / mission.target) * 100"
        />
        <span
          class="min-w-20 text-right text-sm font-semibold tabular-nums"
          :data-test="`mission-${mission.id}-row__progress-indicator`"
        >
          {{ mission.progress.toLocaleString('en-US') }} /
          {{ mission.target.toLocaleString('en-US') }}
          <template v-if="mission.isCompleted">✓</template>
        </span>
      </div>
      <MissionClaimButton
        v-if="mission.isCompleted"
        :mission="mission"
      />
      <MissionRewardList
        v-else
        :reward="mission.reward"
      />
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { Progress } from '@/shared/components/ui/progress';
import { cn } from '@/shared/lib/utils';
import type { Mission } from '../../../types/page-props/MissionsIndexPageProps';
import MissionClaimButton from './MissionClaimButton.vue';
import MissionRewardList from './MissionRewardList.vue';

const props = defineProps<{
  mission: Mission;
}>();

const rewardSummary = computed(() =>
  [
    ...(props.mission.reward.money > 0
      ? [`₽ ${props.mission.reward.money.toLocaleString('en-US')}`]
      : []),
    ...props.mission.reward.items.map((item) => item.name),
  ].join(', '),
);
</script>
