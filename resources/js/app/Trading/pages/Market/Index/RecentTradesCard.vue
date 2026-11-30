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
          <PlayerNameLink
            :id="trade.sellerId"
            :name="trade.sellerName"
          />
          traded
          <TradedPokemonBadge :pokemon="trade.listedPokemon" />
          <template v-if="trade.buyerId && trade.buyerName">
            to
            <PlayerNameLink
              :id="trade.buyerId"
              :name="trade.buyerName"
            />
          </template>
          <template
            v-if="trade.offeredPokemon.length + trade.offeredItems.length > 0"
          >
            for
            <template
              v-for="(pokemon, index) in trade.offeredPokemon"
              :key="index"
            >
              <span v-if="index > 0">+</span>
              <TradedPokemonBadge :pokemon="pokemon" />
            </template>
            <span
              v-for="(item, index) in trade.offeredItems"
              :key="item"
            >
              {{ index > 0 || trade.offeredPokemon.length > 0 ? '+ ' : ''
              }}{{ item }}
            </span>
          </template>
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
import PlayerNameLink from '@/shared/components/game/PlayerNameLink.vue';
import { Card } from '@/shared/components/ui/card';
import type { TradeMarketIndexPageProps } from '../../../types/page-props/TradeMarketIndexPageProps';
import TradedPokemonBadge from './TradedPokemonBadge.vue';

const page = usePage<TradeMarketIndexPageProps>();
</script>
