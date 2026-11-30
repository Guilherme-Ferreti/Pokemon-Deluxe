<template>
  <Card
    :class="
      cn(
        'flex-row flex-wrap items-center gap-x-4 gap-y-3 px-6',
        isStreakBonus &&
          'border-amber-400 ring-1 ring-amber-400 dark:border-amber-500 dark:ring-amber-500',
        !isStreakBonus &&
          mission.isCompleted &&
          !mission.isClaimed &&
          'border-green-600/40 ring-1 ring-green-600/20 dark:border-green-400/40 dark:ring-green-400/20',
        mission.isClaimed && 'opacity-55',
      )
    "
    :data-test="`mission-${mission.id}-card`"
  >
    <div class="flex min-w-0 flex-[1_1_280px] flex-col gap-2">
      <div class="flex flex-wrap items-center gap-2">
        <MissionDifficultyBadge
          v-if="mission.difficulty"
          :difficulty="mission.difficulty"
        />
        <Badge
          v-if="isStreakBonus"
          variant="outline"
          class="border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-300"
        >
          Streak bonus
        </Badge>
        <span class="font-semibold">{{ mission.description }}</span>
      </div>
      <div
        v-if="!isStreakBonus"
        class="flex items-center gap-3"
      >
        <Progress
          class="flex-1"
          :model-value="(mission.progress / mission.target) * 100"
        />
        <span
          class="min-w-16 text-right text-sm font-semibold tabular-nums"
          :data-test="`mission-${mission.id}-card__progress-indicator`"
        >
          {{ mission.progress.toLocaleString('en-US') }} /
          {{ mission.target.toLocaleString('en-US') }}
          <template v-if="mission.isCompleted">✓</template>
        </span>
      </div>
      <MissionRewardList
        v-if="!mission.isClaimed"
        :reward="mission.reward"
      />
    </div>
    <div class="ml-auto flex flex-col items-end gap-2">
      <span
        v-if="mission.isClaimed"
        class="text-sm text-muted-foreground"
      >
        Claimed ✓
      </span>
      <MissionClaimButton
        v-else-if="mission.isCompleted"
        :mission="mission"
      />
      <MissionRerollButton
        v-else-if="!isStreakBonus"
        :mission="mission"
      />
    </div>
  </Card>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import MissionDifficultyBadge from '@/shared/components/game/MissionDifficultyBadge.vue';
import { Badge } from '@/shared/components/ui/badge';
import { Card } from '@/shared/components/ui/card';
import { Progress } from '@/shared/components/ui/progress';
import { cn } from '@/shared/lib/utils';
import type { Mission } from '../../../types/page-props/MissionsIndexPageProps';
import MissionClaimButton from './MissionClaimButton.vue';
import MissionRerollButton from './MissionRerollButton.vue';
import MissionRewardList from './MissionRewardList.vue';

const props = defineProps<{
  mission: Mission;
}>();

const isStreakBonus = computed(() => props.mission.difficulty === null);
</script>
