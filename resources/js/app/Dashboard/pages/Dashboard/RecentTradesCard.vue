<template>
  <Card data-test="recent-trades-card">
    <CardHeader class="flex flex-row items-center justify-between">
      <CardTitle>Recent trades</CardTitle>
      <Button
        variant="link"
        size="sm"
        class="px-0"
        as-child
      >
        <Link :href="route('trading.web.index')">Trade market</Link>
      </Button>
    </CardHeader>
    <CardContent>
      <Deferred data="recentTrades">
        <template #fallback>
          <FeedSkeleton :rows="3" />
        </template>
        <ul
          v-if="trades.length > 0"
          class="flex flex-col divide-y"
        >
          <li
            v-for="trade in trades"
            :key="trade.id"
            class="flex flex-wrap items-center gap-x-1.5 gap-y-1 py-2 text-sm"
            :data-test="`recent-trades-card__trade-${trade.id}-item`"
          >
            <RecentTradeSentence :trade="trade" />
            <span class="ml-auto text-xs text-muted-foreground">
              {{ trade.tradedAgo }}
            </span>
          </li>
        </ul>
        <p
          v-else
          class="text-sm text-muted-foreground"
          data-test="recent-trades-card__empty-state"
        >
          No trades yet. The first one shows up here.
        </p>
      </Deferred>
    </CardContent>
  </Card>
</template>

<script setup lang="ts">
import { Deferred, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import RecentTradeSentence from '@/shared/components/game/RecentTradeSentence.vue';
import { Button } from '@/shared/components/ui/button';
import {
  Card,
  CardContent,
  CardHeader,
  CardTitle,
} from '@/shared/components/ui/card';
import { route } from '@/shared/types/helpers/route';
import type { DashboardPageProps } from '../../types/page-props/DashboardPageProps';
import FeedSkeleton from './FeedSkeleton.vue';

const page = usePage<DashboardPageProps>();

const trades = computed(() => page.props.recentTrades ?? []);
</script>
