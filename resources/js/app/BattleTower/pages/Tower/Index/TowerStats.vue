<template>
  <div
    class="grid grid-cols-2 gap-4 sm:max-w-md"
    data-test="tower-stats"
  >
    <Card class="gap-1 py-4">
      <CardContent class="flex flex-col gap-1 px-4">
        <span class="text-xs text-muted-foreground">Best floor</span>
        <strong
          class="text-2xl tabular-nums"
          data-test="tower-stats__best-floor-indicator"
        >
          {{ page.props.bestFloor.toLocaleString('en-US') }}
        </strong>
      </CardContent>
    </Card>
    <Card class="gap-1 py-4">
      <CardContent class="flex flex-col gap-1 px-4">
        <span class="text-xs text-muted-foreground">Battle Points</span>
        <strong
          class="text-2xl tabular-nums"
          data-test="tower-stats__battle-points-indicator"
        >
          {{ page.props.battlePoints.toLocaleString('en-US') }}
        </strong>
      </CardContent>
    </Card>
  </div>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Card, CardContent } from '@/shared/components/ui/card';
import type { BattleTowerIndexPageProps } from '../../../types/page-props/BattleTowerIndexPageProps';

const page = usePage<BattleTowerIndexPageProps>();
</script>
