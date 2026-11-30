<template>
  <Card data-test="daily-missions-card">
    <CardHeader class="flex flex-row items-center justify-between">
      <CardTitle>Daily missions</CardTitle>
      <span class="text-xs text-muted-foreground">
        New in
        <MissionResetCountdown :resets-at="dailyMissions.resetsAt" />
      </span>
    </CardHeader>
    <CardContent class="flex flex-col gap-3">
      <ul class="flex flex-col divide-y">
        <li
          v-for="mission in dailyMissions.missions"
          :key="mission.id"
          class="flex items-center gap-3 py-2 text-sm"
          :data-test="`daily-missions-card__mission-${mission.id}-item`"
        >
          <MissionDifficultyBadge
            v-if="mission.difficulty"
            :difficulty="mission.difficulty"
          />
          <span class="flex-1">{{ mission.description }}</span>
          <span
            class="tabular-nums"
            :class="
              mission.isCompleted
                ? 'font-semibold text-green-700 dark:text-green-400'
                : 'text-muted-foreground'
            "
          >
            {{ mission.progress }} / {{ mission.target }}
            <template v-if="mission.isCompleted">✓</template>
          </span>
        </li>
      </ul>
      <div class="flex items-center justify-between text-sm">
        <span data-test="daily-missions-card__streak">
          <strong>Streak:</strong>
          <span class="tabular-nums">
            {{ dailyMissions.streak }}
            {{ dailyMissions.streak === 1 ? 'day' : 'days' }}
          </span>
        </span>
        <Button
          variant="link"
          size="sm"
          class="px-0"
          as-child
        >
          <Link :href="route('missions.web.index')">All missions</Link>
        </Button>
      </div>
    </CardContent>
  </Card>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import MissionDifficultyBadge from '@/shared/components/game/MissionDifficultyBadge.vue';
import MissionResetCountdown from '@/shared/components/game/MissionResetCountdown.vue';
import { Button } from '@/shared/components/ui/button';
import {
  Card,
  CardContent,
  CardHeader,
  CardTitle,
} from '@/shared/components/ui/card';
import { route } from '@/shared/types/helpers/route';
import type { DashboardPageProps } from '../../types/page-props/DashboardPageProps';

const page = usePage<DashboardPageProps>();

const dailyMissions = computed(() => page.props.dailyMissions);
</script>
