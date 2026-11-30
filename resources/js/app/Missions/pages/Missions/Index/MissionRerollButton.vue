<template>
  <Tooltip v-if="page.props.isRerollUsed">
    <TooltipTrigger as-child>
      <span tabindex="0">
        <Button
          type="button"
          variant="ghost"
          :data-test="`mission-${mission.id}-reroll-button`"
          disabled
        >
          <IconRefresh />
          Reroll
        </Button>
      </span>
    </TooltipTrigger>
    <TooltipContent>One reroll per day</TooltipContent>
  </Tooltip>
  <Button
    v-else
    type="button"
    variant="ghost"
    :data-test="`mission-${mission.id}-reroll-button`"
    :disabled="isRequestRunning"
    @click="reroll"
  >
    <IconRefresh />
    Reroll
  </Button>
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { IconRefresh } from '@tabler/icons-vue';
import { Button } from '@/shared/components/ui/button';
import {
  Tooltip,
  TooltipContent,
  TooltipTrigger,
} from '@/shared/components/ui/tooltip';
import { useIsRequestRunning } from '@/shared/composables/useIsRequestRunning';
import { route } from '@/shared/types/helpers/route';
import type {
  Mission,
  MissionsIndexPageProps,
} from '../../../types/page-props/MissionsIndexPageProps';

const props = defineProps<{
  mission: Mission;
}>();

const page = usePage<MissionsIndexPageProps>();

const isRequestRunning = useIsRequestRunning();

const reroll = () => {
  router.post(
    route('missions.web.reroll', { userMission: props.mission.id }),
    {},
    { preserveScroll: true },
  );
};
</script>
