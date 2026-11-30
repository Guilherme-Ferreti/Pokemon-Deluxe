<template>
  <Card data-test="missions-all-done-card">
    <Empty>
      <EmptyHeader>
        <EmptyMedia variant="icon">
          <IconCheck />
        </EmptyMedia>
        <EmptyTitle>All done for today</EmptyTitle>
        <EmptyDescription>
          New missions in
          <MissionResetCountdown :resets-at="page.props.resetsAt" />. Your
          streak is now
          {{ page.props.streak }}
          {{ page.props.streak === 1 ? 'day' : 'days' }}.
        </EmptyDescription>
      </EmptyHeader>
      <EmptyContent>
        <Button
          type="button"
          variant="outline"
          data-test="missions-all-done-card__see-achievements-button"
          @click="emit('seeAchievements')"
        >
          See achievements
        </Button>
      </EmptyContent>
    </Empty>
  </Card>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { IconCheck } from '@tabler/icons-vue';
import MissionResetCountdown from '@/shared/components/game/MissionResetCountdown.vue';
import { Button } from '@/shared/components/ui/button';
import { Card } from '@/shared/components/ui/card';
import {
  Empty,
  EmptyContent,
  EmptyDescription,
  EmptyHeader,
  EmptyMedia,
  EmptyTitle,
} from '@/shared/components/ui/empty';
import type { MissionsIndexPageProps } from '../../../types/page-props/MissionsIndexPageProps';

const emit = defineEmits<{
  seeAchievements: [];
}>();

const page = usePage<MissionsIndexPageProps>();
</script>
