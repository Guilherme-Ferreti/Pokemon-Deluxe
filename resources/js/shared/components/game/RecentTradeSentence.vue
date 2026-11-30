<template>
  <span class="contents">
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
        {{ index > 0 || trade.offeredPokemon.length > 0 ? '+ ' : '' }}{{ item }}
      </span>
    </template>
  </span>
</template>

<script setup lang="ts">
import PlayerNameLink from '@/shared/components/game/PlayerNameLink.vue';
import TradedPokemonBadge from '@/shared/components/game/TradedPokemonBadge.vue';
import type { RecentTrade } from '@/shared/types/response';

defineProps<{
  trade: RecentTrade;
}>();
</script>
