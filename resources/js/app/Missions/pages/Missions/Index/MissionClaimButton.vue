<template>
  <div class="contents">
    <Button
      type="button"
      :data-test="`mission-${mission.id}-claim-button`"
      :disabled="isRequestRunning"
      @click="claim(false)"
    >
      Claim
    </Button>
    <AlertDialog v-model:open="isOverflowDialogOpen">
      <AlertDialogContent
        :data-test="`mission-${mission.id}-claim-button__overflow-dialog`"
      >
        <AlertDialogHeader>
          <AlertDialogTitle>Some of this reward won't fit</AlertDialogTitle>
          <AlertDialogDescription>
            You can hold up to
            {{ page.props.maxStack.toLocaleString('en-US') }} of each item.
          </AlertDialogDescription>
        </AlertDialogHeader>
        <ul class="flex flex-col gap-1.5 rounded-lg border p-3 text-sm">
          <li
            v-for="item in overflowingItems"
            :key="item"
            class="flex justify-between gap-4"
          >
            <span>{{ item }}</span>
            <span class="text-muted-foreground">won't fit</span>
          </li>
        </ul>
        <p class="text-sm">
          Claim anyway and lose what doesn't fit, or use some items first.
        </p>
        <AlertDialogFooter>
          <AlertDialogCancel>Not now</AlertDialogCancel>
          <AlertDialogAction
            :data-test="`mission-${mission.id}-claim-button__claim-anyway-button`"
            :disabled="isRequestRunning"
            @click.prevent="claim(true)"
          >
            Claim anyway
          </AlertDialogAction>
        </AlertDialogFooter>
      </AlertDialogContent>
    </AlertDialog>
  </div>
</template>

<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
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
} from '@/shared/components/ui/alert-dialog';
import { Button } from '@/shared/components/ui/button';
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

const isOverflowDialogOpen = ref(false);

const overflowingItems = ref<string[]>([]);

const form = useForm({ acceptOverflow: false });

const claim = (acceptOverflow: boolean) => {
  form.acceptOverflow = acceptOverflow;

  form.post(route('missions.web.claim', { userMission: props.mission.id }), {
    preserveScroll: true,
    onFlash: (flash) => {
      if (flash.rewardOverflow?.missionId === props.mission.id) {
        overflowingItems.value = flash.rewardOverflow.overflowingItems;
        isOverflowDialogOpen.value = true;
      }
    },
    onSuccess: () => {
      if (acceptOverflow) {
        isOverflowDialogOpen.value = false;
      }
    },
  });
};
</script>
