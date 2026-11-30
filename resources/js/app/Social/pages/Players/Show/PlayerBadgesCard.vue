<template>
  <Card data-test="player-badges-card">
    <CardHeader>
      <CardTitle>Badges</CardTitle>
    </CardHeader>
    <CardContent class="flex flex-col gap-3">
      <ul
        v-if="startedRegions.length > 0"
        class="flex flex-col divide-y"
      >
        <li
          v-for="region in startedRegions"
          :key="region.region"
          class="flex flex-wrap items-center gap-x-4 gap-y-2 py-2"
          :data-test="`player-badges-card__region-${region.region}-item`"
        >
          <span class="w-16 text-sm font-semibold">{{ region.label }}</span>
          <span
            class="flex gap-1.5"
            :aria-label="`${earnedCount(region)} of ${region.badges.length} badges`"
          >
            <span
              v-for="badge in region.badges"
              :key="badge.name"
              class="size-4 rounded-[5px] border-2"
              :class="
                badge.isEarned
                  ? 'border-amber-400 bg-amber-100 dark:border-amber-500 dark:bg-amber-950'
                  : 'border-dashed border-muted-foreground/40'
              "
              :title="badge.isEarned ? badge.name : `${badge.name}: not earned`"
            />
          </span>
          <span class="text-sm text-muted-foreground tabular-nums">
            {{ earnedCount(region) }} / {{ region.badges.length }}
          </span>
          <span class="flex gap-1.5">
            <Badge
              v-if="region.hasBeatenEliteFour"
              variant="secondary"
            >
              Elite Four
              <IconCheck />
            </Badge>
            <Badge
              v-if="region.isChampion"
              variant="outline"
              class="border-amber-300 bg-amber-100 text-amber-800 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-300"
            >
              Champion
            </Badge>
          </span>
        </li>
      </ul>
      <p
        v-if="untouchedRegions.length > 0"
        class="text-sm text-muted-foreground"
        data-test="player-badges-card__no-badges-text"
      >
        {{
          startedRegions.length > 0
            ? `No badges yet in ${untouchedRegions.map((region) => region.label).join(', ')}.`
            : 'No badges yet.'
        }}
      </p>
    </CardContent>
  </Card>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { IconCheck } from '@tabler/icons-vue';
import { computed } from 'vue';
import { Badge } from '@/shared/components/ui/badge';
import {
  Card,
  CardContent,
  CardHeader,
  CardTitle,
} from '@/shared/components/ui/card';
import type {
  PlayerShowPageProps,
  RegionBadges,
} from '../../../types/page-props/PlayerShowPageProps';

const page = usePage<PlayerShowPageProps>();

const earnedCount = (region: RegionBadges) =>
  region.badges.filter((badge) => badge.isEarned).length;

const hasProgress = (region: RegionBadges) =>
  earnedCount(region) > 0 || region.hasBeatenEliteFour || region.isChampion;

const startedRegions = computed(() =>
  page.props.player.regions.filter(hasProgress),
);

const untouchedRegions = computed(() =>
  page.props.player.regions.filter((region) => !hasProgress(region)),
);
</script>
