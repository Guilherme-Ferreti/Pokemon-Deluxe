<template>
  <Card
    v-if="page.props.history.length > 0"
    class="gap-0 py-0"
  >
    <ul
      class="flex flex-col divide-y"
      data-test="trade-history-list"
    >
      <li
        v-for="entry in page.props.history"
        :key="entry.id"
        class="flex flex-wrap items-center gap-3 px-4 py-3"
        :data-test="`trade-history-list__entry-${entry.id}`"
      >
        <TradeStatusBadge :status="entry.status" />
        <p class="min-w-0 flex-1 text-sm">
          <template
            v-for="(segment, index) in entry.segments"
            :key="index"
          >
            <strong v-if="segment.isStrong">{{ segment.text }}</strong>
            <template v-else>{{ segment.text }}</template>
          </template>
        </p>
        <span class="text-xs text-muted-foreground tabular-nums">
          {{ entry.date }}
        </span>
      </li>
    </ul>
  </Card>
  <AppEmptyState
    v-else
    title="Nothing finished yet"
    description="Trades, cancelled and expired listings, and offers that ended show up here."
    data-test="trade-history-list__empty-state"
    :icon="IconHistory"
  />
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { IconHistory } from '@tabler/icons-vue';
import AppEmptyState from '@/shared/components/content/AppEmptyState.vue';
import { Card } from '@/shared/components/ui/card';
import type { MyTradesIndexPageProps } from '../../../types/page-props/MyTradesIndexPageProps';
import TradeStatusBadge from './TradeStatusBadge.vue';

const page = usePage<MyTradesIndexPageProps>();
</script>
