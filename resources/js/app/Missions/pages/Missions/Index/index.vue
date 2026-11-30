<template>
  <Head title="Missions" />
  <AppPageHeader
    title="Missions"
    description="Finish missions to earn boost stones, TMs and more."
  >
    <p class="text-sm text-muted-foreground">
      New daily missions in
      <MissionResetCountdown class="font-semibold text-foreground" />
    </p>
  </AppPageHeader>
  <MissionsAllDoneCard v-if="isAllDone" />
  <div
    v-else
    class="flex flex-col gap-4"
  >
    <MissionCard
      v-for="mission in page.props.streakBonuses"
      :key="mission.id"
      :mission="mission"
    />
    <MissionCard
      v-for="mission in page.props.dailies"
      :key="mission.id"
      :mission="mission"
    />
    <MissionStreakCard />
  </div>
</template>

<script setup lang="ts">
import { Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppPageHeader from '@/shared/components/layout/AppPageHeader.vue';
import { route } from '@/shared/types/helpers/route';
import type { MissionsIndexPageProps } from '../../../types/page-props/MissionsIndexPageProps';
import MissionCard from './MissionCard.vue';
import MissionResetCountdown from './MissionResetCountdown.vue';
import MissionsAllDoneCard from './MissionsAllDoneCard.vue';
import MissionStreakCard from './MissionStreakCard.vue';

setLayoutProps({
  breadcrumbs: [
    {
      name: 'Missions',
      href: route('missions.web.index'),
    },
    {
      name: 'Daily',
    },
  ],
});

const page = usePage<MissionsIndexPageProps>();

const isAllDone = computed(
  () =>
    page.props.streakBonuses.length === 0 &&
    page.props.dailies.every((mission) => mission.isClaimed),
);
</script>
