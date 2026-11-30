<template>
  <Head title="Dashboard" />
  <AppPageHeader
    description="Here's what's happening."
    :title="`Welcome back, ${page.props.auth.user?.name}!`"
  />
  <div class="grid gap-4 lg:grid-cols-2">
    <WaitingForYouCard />
    <DailyMissionsCard />
  </div>
  <div class="grid gap-4 lg:grid-cols-2">
    <LatestCapturesCard />
    <RecentTradesCard />
  </div>
  <ShortcutList />
</template>

<script setup lang="ts">
import { Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import AppPageHeader from '@/shared/components/layout/AppPageHeader.vue';
import { route } from '@/shared/types/helpers/route';
import type { DashboardPageProps } from '../../types/page-props/DashboardPageProps';
import DailyMissionsCard from './DailyMissionsCard.vue';
import LatestCapturesCard from './LatestCapturesCard.vue';
import RecentTradesCard from './RecentTradesCard.vue';
import ShortcutList from './ShortcutList.vue';
import WaitingForYouCard from './WaitingForYouCard.vue';

const page = usePage<DashboardPageProps>();

setLayoutProps({
  breadcrumbs: [
    {
      name: 'Dashboard',
      href: route('dashboard.web.home'),
    },
    {
      name: 'Overview',
    },
  ],
});
</script>
