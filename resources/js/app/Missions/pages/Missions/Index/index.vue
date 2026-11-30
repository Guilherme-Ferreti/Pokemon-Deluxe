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
  <MissionsTabs />
</template>

<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppPageHeader from '@/shared/components/layout/AppPageHeader.vue';
import MissionResetCountdown from './MissionResetCountdown.vue';
import MissionsTabs from './MissionsTabs.vue';
</script>
