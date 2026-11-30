<template>
  <Badge
    class="tabular-nums"
    :variant="pokemon.isShiny ? 'outline' : 'secondary'"
    :class="
      pokemon.isShiny &&
      'border-amber-300 bg-amber-100 text-amber-800 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-300'
    "
  >
    {{ pokemon.name }} Lv {{ pokemon.level
    }}<template v-if="pokemon.boost > 0"> +{{ pokemon.boost }}</template>
  </Badge>
</template>

<script setup lang="ts">
import { Badge } from '@/shared/components/ui/badge';
import type { TradedPokemon } from '../../../types/page-props/TradeMarketIndexPageProps';

defineProps<{
  pokemon: TradedPokemon;
}>();
</script>
