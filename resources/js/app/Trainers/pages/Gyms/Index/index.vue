<template>
  <Head title="Gyms" />
  <AppPageHeader
    title="Gyms"
    description="Earn all 8 badges of a region to challenge its Elite Four."
  />
  <GymsRegionTabs />
</template>

<script setup lang="ts">
import { Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import AppPageHeader from '@/shared/components/layout/AppPageHeader.vue';
import { route } from '@/shared/types/helpers/route';
import type { GymsIndexPageProps } from '../../../types/page-props/GymsIndexPageProps';
import GymsRegionTabs from './GymsRegionTabs.vue';

const page = usePage<GymsIndexPageProps>();

setLayoutProps({
  breadcrumbs: [
    {
      name: 'Gyms',
      href: route('trainers.web.gyms.index'),
    },
    {
      name:
        page.props.regions.find((region) => region.value === page.props.region)
          ?.label ?? '',
    },
  ],
});
</script>
