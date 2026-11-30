<template>
  <div
    class="grid grid-cols-[repeat(auto-fill,minmax(9.5rem,1fr))] gap-3"
    data-test="gym-badge-case"
  >
    <GymBadgeTile
      v-for="gym in page.props.gyms"
      :key="gym.id"
      :gym="gym"
      @click="openGym(gym)"
    />
  </div>
  <GymChallengeDialog
    v-if="selectedGym"
    :key="selectedGym.id"
    v-model:open="isDialogOpen"
    :gym="selectedGym"
  />
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import type {
  Gym,
  GymsIndexPageProps,
} from '../../../types/page-props/GymsIndexPageProps';
import GymBadgeTile from './GymBadgeTile.vue';
import GymChallengeDialog from './GymChallengeDialog.vue';

const page = usePage<GymsIndexPageProps>();

const selectedGym = ref<Gym | null>(null);

const isDialogOpen = ref(false);

const openGym = (gym: Gym) => {
  selectedGym.value = gym;
  isDialogOpen.value = true;
};
</script>
