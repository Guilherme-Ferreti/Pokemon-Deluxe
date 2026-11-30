<template>
  <AlertDialog v-model:open="isOpen">
    <AlertDialogContent data-test="gym-fewer-pokemon-dialog">
      <AlertDialogHeader>
        <AlertDialogTitle>
          Challenge with {{ chosenCount }} of {{ gym.teamSize }} Pokémon?
        </AlertDialogTitle>
        <AlertDialogDescription>
          {{ gym.name }} brings {{ gym.teamSize }} Pokémon. You can battle with
          fewer, but you'll be at a disadvantage.
        </AlertDialogDescription>
      </AlertDialogHeader>
      <AlertDialogFooter>
        <AlertDialogCancel>Choose more</AlertDialogCancel>
        <AlertDialogAction
          data-test="gym-fewer-pokemon-dialog__challenge-button"
          :disabled="isRequestRunning"
          @click.prevent="emit('confirm')"
        >
          Challenge anyway
        </AlertDialogAction>
      </AlertDialogFooter>
    </AlertDialogContent>
  </AlertDialog>
</template>

<script setup lang="ts">
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
} from '@/shared/components/ui/alert-dialog';
import type { Gym } from '../../../types/page-props/GymsIndexPageProps';

defineProps<{
  gym: Gym;
  chosenCount: number;
  isRequestRunning: boolean;
}>();

const emit = defineEmits<{
  confirm: [];
}>();

const isOpen = defineModel<boolean>('open', { default: false });
</script>
