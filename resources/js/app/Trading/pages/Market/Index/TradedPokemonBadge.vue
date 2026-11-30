<template>
  <Badge
    class="tabular-nums"
    variant="secondary"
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
