<template>
  <li
    class="flex items-center gap-1.5 rounded-md border bg-card py-1 pr-2 pl-1 text-sm"
  >
    <PokemonTypeBadges :types="[move.type]" />
    <MoveNameLabel
      class="truncate"
      :name="move.name"
      :is-z-move="move.isZMove"
      :is-dynamax-move="move.isDynamaxMove"
    />
    <span
      v-if="move.power !== null"
      class="text-xs text-muted-foreground tabular-nums"
    >
      {{ move.power }}
    </span>
  </li>
</template>

<script setup lang="ts">
import MoveNameLabel from '@/shared/components/game/MoveNameLabel.vue';
import PokemonTypeBadges from '@/shared/components/game/PokemonTypeBadges.vue';
import type { PokemonDetailsMove } from '@/shared/types/response';

defineProps<{
  move: PokemonDetailsMove;
}>();
</script>
