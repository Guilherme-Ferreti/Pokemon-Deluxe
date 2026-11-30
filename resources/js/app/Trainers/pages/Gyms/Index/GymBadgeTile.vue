<template>
  <button
    type="button"
    class="flex flex-col items-center gap-2 rounded-xl border bg-card px-2.5 pt-4 pb-3.5 text-center transition-colors duration-200 hover:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none motion-reduce:transition-none"
    :data-test="`gym-${gym.position}-badge-tile--${gym.isWon ? 'won' : 'missing'}`"
  >
    <GymBadge :is-earned="gym.isWon" />
    <span class="text-sm font-semibold">{{ gym.badgeName }}</span>
    <PokemonTypeBadges :types="[gym.gymType ?? undefined]" />
    <span class="text-xs text-muted-foreground">
      {{ gym.name }}<template v-if="gym.isWon"> · won</template>
    </span>
  </button>
</template>

<script setup lang="ts">
import PokemonTypeBadges from '@/shared/components/game/PokemonTypeBadges.vue';
import type { Gym } from '../../../types/page-props/GymsIndexPageProps';
import GymBadge from './GymBadge.vue';

defineProps<{
  gym: Gym;
}>();
</script>
