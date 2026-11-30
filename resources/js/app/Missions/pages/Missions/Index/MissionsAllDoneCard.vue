<template>
  <Card data-test="missions-all-done-card">
    <Empty>
      <EmptyHeader>
        <EmptyMedia variant="icon">
          <IconCheck />
        </EmptyMedia>
        <EmptyTitle>All done for today</EmptyTitle>
        <EmptyDescription>
          New missions in <MissionResetCountdown />. Your streak is now
          {{ page.props.streak }}
          {{ page.props.streak === 1 ? 'day' : 'days' }}.
        </EmptyDescription>
      </EmptyHeader>
    </Empty>
  </Card>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { IconCheck } from '@tabler/icons-vue';
import { Card } from '@/shared/components/ui/card';
import {
  Empty,
  EmptyDescription,
  EmptyHeader,
  EmptyMedia,
  EmptyTitle,
} from '@/shared/components/ui/empty';
import type { MissionsIndexPageProps } from '../../../types/page-props/MissionsIndexPageProps';
import MissionResetCountdown from './MissionResetCountdown.vue';

const page = usePage<MissionsIndexPageProps>();
</script>
