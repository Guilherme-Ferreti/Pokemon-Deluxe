<template>
  <section
    class="flex flex-col gap-2"
    :data-test="`mission-achievement-${group.category}-group`"
  >
    <div class="flex items-center justify-between gap-4">
      <h2 class="text-base font-semibold">{{ group.label }}</h2>
      <span
        class="text-sm text-muted-foreground tabular-nums"
        :data-test="`mission-achievement-${group.category}-group__count-indicator`"
      >
        {{ group.completedCount }} / {{ group.achievements.length }}
      </span>
    </div>
    <Card class="gap-0 divide-y py-0">
      <MissionAchievementRow
        v-for="mission in group.achievements"
        :key="mission.id"
        :mission="mission"
      />
    </Card>
  </section>
</template>

<script setup lang="ts">
import { Card } from '@/shared/components/ui/card';
import type { MissionAchievementGroup } from '../../../types/page-props/MissionsIndexPageProps';
import MissionAchievementRow from './MissionAchievementRow.vue';

defineProps<{
  group: MissionAchievementGroup;
}>();
</script>
