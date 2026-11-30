<template>
  <AlertDialog v-model:open="isOpen">
    <AlertDialogTrigger as-child>
      <Button
        type="button"
        variant="outline"
        class="border-destructive/40 text-destructive hover:bg-destructive/10 hover:text-destructive"
        :disabled="disabled"
        :data-test="`${testId}-button`"
      >
        Quit the Elite Four
      </Button>
    </AlertDialogTrigger>
    <AlertDialogContent :data-test="`${testId}-dialog`">
      <AlertDialogHeader>
        <AlertDialogTitle
          >Quit the {{ regionLabel }} Elite Four?</AlertDialogTitle
        >
        <AlertDialogDescription>
          Your run ends here. Next time you start again from
          {{ firstMemberName }}.
        </AlertDialogDescription>
      </AlertDialogHeader>
      <AlertDialogFooter>
        <AlertDialogCancel>Keep going</AlertDialogCancel>
        <AlertDialogAction
          variant="destructive"
          :disabled="form.processing"
          :data-test="`${testId}-dialog__quit-button`"
          @click.prevent="quit"
        >
          Quit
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

withDefaults(
  defineProps<{
    regionLabel: string;
    firstMemberName: string | null;
    testId: string;
    disabled?: boolean;
  }>(),
  { disabled: false },
);

const isOpen = ref(false);

const form = useForm({});

const quit = () => {
  form.delete(route('trainers.web.elite-four.quit'), {
    onSuccess: () => (isOpen.value = false),
  });
};
</script>
