<template>
  <Head title="Battle Tower" />
  <AppPageHeader
    title="Battle Tower"
    description="Climb as high as you can with 6 Pokémon. Damage carries over between floors."
  />
  <div class="flex flex-col gap-4">
    <TowerStats />
    <template v-if="page.props.activeRun">
      <Alert
        v-if="page.props.activeRun.isCheckpointReached"
        class="border-green-600/40 bg-green-50 text-green-800 dark:border-green-400/40 dark:bg-green-950 dark:text-green-300"
      >
        <IconHeartPlus />
        <AlertTitle>Checkpoint! Your team was fully healed.</AlertTitle>
        <AlertDescription class="text-green-800 dark:text-green-300">
          Next checkpoint at floor
          {{ page.props.activeRun.nextCheckpoint.toLocaleString('en-US') }}.
        </AlertDescription>
      </Alert>
      <TowerRunCard />
    </template>
    <TowerRunSummaryCard
      v-else-if="page.props.endedRun && !isStartingNewRun"
      @start-new-run="isStartingNewRun = true"
    />
    <TowerLobbyCard v-else />
  </div>
</template>

<script setup lang="ts">
import { Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import { IconHeartPlus } from '@tabler/icons-vue';
import { ref } from 'vue';
import AppPageHeader from '@/shared/components/layout/AppPageHeader.vue';
import {
  Alert,
  AlertDescription,
  AlertTitle,
} from '@/shared/components/ui/alert';
import { route } from '@/shared/types/helpers/route';
import type { BattleTowerIndexPageProps } from '../../../types/page-props/BattleTowerIndexPageProps';
import TowerLobbyCard from './TowerLobbyCard.vue';
import TowerRunCard from './TowerRunCard.vue';
import TowerRunSummaryCard from './TowerRunSummaryCard.vue';
import TowerStats from './TowerStats.vue';

const page = usePage<BattleTowerIndexPageProps>();

const isStartingNewRun = ref(false);

setLayoutProps({
  breadcrumbs: [
    {
      name: 'Battle Tower',
      href: route('battle-tower.web.index'),
    },
  ],
});
</script>
