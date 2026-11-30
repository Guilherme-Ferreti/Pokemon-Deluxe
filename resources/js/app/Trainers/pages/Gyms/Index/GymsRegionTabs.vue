<template>
  <Tabs
    class="gap-4"
    data-test="gyms-region-tabs"
    :model-value="page.props.region"
    @update:model-value="showRegion"
  >
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div class="max-w-full overflow-x-auto">
        <TabsList>
          <TabsTrigger
            v-for="region in page.props.regions"
            :key="region.value"
            :value="region.value"
            :data-test="`gyms-region-tabs__${region.value}-button`"
          >
            {{ region.label }}
          </TabsTrigger>
        </TabsList>
      </div>
      <strong
        class="text-sm tabular-nums"
        data-test="gyms-region-tabs__badge-count-indicator"
      >
        Badges {{ page.props.badgeCount }} / {{ page.props.gyms.length }}
      </strong>
    </div>
    <BattleInProgressNotice
      v-if="page.props.isBattleInProgress"
      description="Finish it before challenging a gym."
    />
    <GymBadgeCase />
    <EliteFourCard />
  </Tabs>
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import BattleInProgressNotice from '@/shared/components/game/BattleInProgressNotice.vue';
import { Tabs, TabsList, TabsTrigger } from '@/shared/components/ui/tabs';
import { route } from '@/shared/types/helpers/route';
import type { GymsIndexPageProps } from '../../../types/page-props/GymsIndexPageProps';
import EliteFourCard from './EliteFourCard.vue';
import GymBadgeCase from './GymBadgeCase.vue';

const page = usePage<GymsIndexPageProps>();

const showRegion = (region: string | number) => {
  router.get(
    route('trainers.web.gyms.index'),
    { region },
    { preserveScroll: true },
  );
};
</script>
