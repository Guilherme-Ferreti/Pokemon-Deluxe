<template>
  <section
    class="flex flex-col gap-2"
    data-test="recent-trades-card"
  >
    <h2 class="text-base font-semibold">Recent trades</h2>
    <Card class="gap-0 py-2">
      <ul
        v-if="page.props.recentTrades.length > 0"
        class="flex flex-col divide-y"
      >
        <li
          v-for="trade in page.props.recentTrades"
          :key="trade.id"
          class="flex flex-wrap items-center gap-x-1.5 gap-y-1 px-4 py-2 text-sm"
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
        class="px-4 py-4 text-sm text-muted-foreground"
        data-test="recent-trades-card__empty-state"
      >
        No trades yet. The first one shows up here.
      </p>
    </Card>
  </section>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import RecentTradeSentence from '@/shared/components/game/RecentTradeSentence.vue';
import { Card } from '@/shared/components/ui/card';
import type { TradeMarketIndexPageProps } from '../../../types/page-props/TradeMarketIndexPageProps';

const page = usePage<TradeMarketIndexPageProps>();
</script>
