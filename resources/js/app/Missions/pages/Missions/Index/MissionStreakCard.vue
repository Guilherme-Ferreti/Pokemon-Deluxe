<template>
  <Card
    class="flex-row flex-wrap items-center justify-between gap-4 px-6"
    data-test="mission-streak-card"
  >
    <div class="flex flex-col gap-0.5">
      <span class="font-semibold">
        Streak:
        <span class="tabular-nums">
          {{ page.props.streak }}
          {{ page.props.streak === 1 ? 'day' : 'days' }}
        </span>
      </span>
      <span class="text-sm text-muted-foreground">
        Finish all 3 dailies every day. Every
        {{ page.props.streakBonusEvery }} days in a row gives a bonus boost
        stone.
      </span>
    </div>
    <div
      class="flex gap-1.5"
      role="img"
      :aria-label="`${filledDots} of ${page.props.streakBonusEvery} days toward the streak bonus`"
    >
      <span
        v-for="dot in page.props.streakBonusEvery"
        :key="dot"
        :class="
          cn(
            'size-3.5 rounded-full border-2',
            dot <= filledDots
              ? 'border-green-600 bg-green-600 dark:border-green-400 dark:bg-green-400'
              : 'border-border',
          )
        "
      />
    </div>
  </Card>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Card } from '@/shared/components/ui/card';
import { cn } from '@/shared/lib/utils';
import type { MissionsIndexPageProps } from '../../../types/page-props/MissionsIndexPageProps';

const page = usePage<MissionsIndexPageProps>();

const filledDots = computed(() => {
  const { streak, streakBonusEvery } = page.props;

  if (streak > 0 && streak % streakBonusEvery === 0) {
    return streakBonusEvery;
  }

  return streak % streakBonusEvery;
});
</script>
