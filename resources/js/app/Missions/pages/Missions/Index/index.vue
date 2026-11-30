<template>
  <Head title="Missions" />
  <AppPageHeader
    title="Missions"
    description="Finish missions to earn boost stones, TMs and more."
  >
    <p class="text-sm text-muted-foreground">
      New daily missions in
      <MissionResetCountdown
        class="font-semibold text-foreground"
        :resets-at="page.props.resetsAt"
      />
    </p>
  </AppPageHeader>
  <MissionsTabs />
</template>

<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import MissionResetCountdown from '@/shared/components/game/MissionResetCountdown.vue';
import AppPageHeader from '@/shared/components/layout/AppPageHeader.vue';
import type { MissionsIndexPageProps } from '../../../types/page-props/MissionsIndexPageProps';
import MissionsTabs from './MissionsTabs.vue';

const page = usePage<MissionsIndexPageProps>();
</script>
