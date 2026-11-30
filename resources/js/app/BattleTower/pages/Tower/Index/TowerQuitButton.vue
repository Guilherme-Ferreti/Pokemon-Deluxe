<template>
  <AlertDialog v-model:open="isOpen">
    <AlertDialogTrigger as-child>
      <Button
        type="button"
        variant="outline"
        class="border-destructive/40 text-destructive hover:bg-destructive/10 hover:text-destructive"
        data-test="tower-quit-button"
        :disabled="disabled"
      >
        Quit run
      </Button>
    </AlertDialogTrigger>
    <AlertDialogContent data-test="tower-quit-button__dialog">
      <AlertDialogHeader>
        <AlertDialogTitle>Quit this run?</AlertDialogTitle>
        <AlertDialogDescription>
          The run ends at floor {{ floor.toLocaleString('en-US') }}. You keep
          your {{ battlePointsEarned.toLocaleString('en-US') }} Battle Points
          and your best floor.
        </AlertDialogDescription>
      </AlertDialogHeader>
      <AlertDialogFooter>
        <AlertDialogCancel>Keep climbing</AlertDialogCancel>
        <AlertDialogAction
          variant="destructive"
          data-test="tower-quit-button__quit-button"
          :disabled="form.processing"
          @click.prevent="quit"
        >
          Quit run
        </AlertDialogAction>
      </AlertDialogFooter>
    </AlertDialogContent>
  </AlertDialog>
</template>

<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
  AlertDialogTrigger,
} from '@/shared/components/ui/alert-dialog';
import { Button } from '@/shared/components/ui/button';
import { route } from '@/shared/types/helpers/route';

defineProps<{
  floor: number;
  battlePointsEarned: number;
  disabled: boolean;
}>();

const isOpen = ref(false);

const form = useForm({});

const quit = () => {
  form.delete(route('battle-tower.web.runs.destroy'), {
    onSuccess: () => (isOpen.value = false),
  });
};
</script>
