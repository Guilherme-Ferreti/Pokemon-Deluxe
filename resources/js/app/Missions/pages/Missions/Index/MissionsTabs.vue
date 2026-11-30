<template>
  <Tabs
    v-model="selectedTab"
    class="gap-4"
    data-test="missions-tabs"
  >
    <TabsList>
      <TabsTrigger
        value="daily"
        data-test="missions-tabs__daily-button"
      >
        Daily
      </TabsTrigger>
      <TabsTrigger
        value="achievements"
        data-test="missions-tabs__achievements-button"
      >
        Achievements
        <Badge
          v-if="claimableAchievementCount > 0"
          class="bg-green-600 text-white dark:bg-green-500"
          :data-test="`missions-tabs__claimable-${claimableAchievementCount}-indicator`"
        >
          {{ claimableAchievementCount }}
        </Badge>
      </TabsTrigger>
    </TabsList>
    <TabsContent value="daily">
      <MissionsAllDoneCard
        v-if="isAllDone"
        @see-achievements="selectedTab = 'achievements'"
      />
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
    </TabsContent>
    <TabsContent value="achievements">
      <div class="flex flex-col gap-6">
        <MissionAchievementGroup
          v-for="group in page.props.achievementGroups"
          :key="group.category"
          :group="group"
        />
      </div>
    </TabsContent>
  </Tabs>
</template>

<script setup lang="ts">
import { setLayoutProps, usePage } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { Badge } from '@/shared/components/ui/badge';
import {
  Tabs,
  TabsContent,
  TabsList,
  TabsTrigger,
} from '@/shared/components/ui/tabs';
import { useTabInUrl } from '@/shared/composables/useTabInUrl';
import { route } from '@/shared/types/helpers/route';
import type { MissionsIndexPageProps } from '../../../types/page-props/MissionsIndexPageProps';
import MissionAchievementGroup from './MissionAchievementGroup.vue';
import MissionCard from './MissionCard.vue';
import MissionsAllDoneCard from './MissionsAllDoneCard.vue';
import MissionStreakCard from './MissionStreakCard.vue';

const page = usePage<MissionsIndexPageProps>();

const selectedTab = useTabInUrl(['daily', 'achievements'], 'daily');

const isAllDone = computed(
  () =>
    page.props.streakBonuses.length === 0 &&
    page.props.dailies.every((mission) => mission.isClaimed),
);

const claimableAchievementCount = computed(
  () =>
    page.props.achievementGroups
      .flatMap((group) => group.achievements)
      .filter((mission) => mission.isCompleted && !mission.isClaimed).length,
);

watch(
  selectedTab,
  (tab) => {
    setLayoutProps({
      breadcrumbs: [
        {
          name: 'Missions',
          href: route('missions.web.index'),
        },
        {
          name: tab === 'daily' ? 'Daily' : 'Achievements',
        },
      ],
    });
  },
  { immediate: true },
);
</script>
