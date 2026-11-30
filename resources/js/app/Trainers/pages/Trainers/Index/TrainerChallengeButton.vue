<template>
  <Button
    type="button"
    :variant="variant"
    :disabled="page.props.isBattleInProgress || isRequestRunning"
    :data-test="testId"
    @click="challenge"
  >
    Battle
  </Button>
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import type { ButtonVariants } from '@/shared/components/ui/button';
import { Button } from '@/shared/components/ui/button';
import { useIsRequestRunning } from '@/shared/composables/useIsRequestRunning';
import { route } from '@/shared/types/helpers/route';
import type {
  TrainerListItem,
  TrainersIndexPageProps,
} from '../../../types/page-props/TrainersIndexPageProps';

const props = defineProps<{
  trainer: TrainerListItem;
  variant: ButtonVariants['variant'];
  testId: string;
}>();

const page = usePage<TrainersIndexPageProps>();

const isRequestRunning = useIsRequestRunning();

const challenge = () => {
  router.post(route('trainers.web.challenge', { trainer: props.trainer.id }));
};
</script>
