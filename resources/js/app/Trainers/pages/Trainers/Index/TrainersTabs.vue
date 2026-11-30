<template>
  <Tabs
    v-model="selectedCategory"
    class="gap-4"
    data-test="trainers-tabs"
  >
    <div class="max-w-full overflow-x-auto">
      <TabsList>
        <TabsTrigger
          v-for="tab in tabs"
          :key="tab.value"
          :value="tab.value"
          :data-test="`trainers-tabs__${tab.value}-button`"
        >
          {{ tab.label }}
        </TabsTrigger>
      </TabsList>
    </div>
    <BattleInProgressNotice
      v-if="page.props.isBattleInProgress"
      description="Finish it before challenging a trainer."
    />
    <Card
      v-if="shownTrainers.length > 0"
      class="gap-0 divide-y py-0"
      data-test="trainers-list"
    >
      <TrainerRow
        v-for="trainer in shownTrainers"
        :key="trainer.id"
        :trainer="trainer"
      />
    </Card>
    <Card
      v-else
      data-test="trainers-empty-state"
    >
      <AppEmptyState
        title="No trainers match your search"
        description="Try another name, or another tab."
      />
    </Card>
  </Tabs>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppEmptyState from '@/shared/components/content/AppEmptyState.vue';
import BattleInProgressNotice from '@/shared/components/game/BattleInProgressNotice.vue';
import { Card } from '@/shared/components/ui/card';
import { Tabs, TabsList, TabsTrigger } from '@/shared/components/ui/tabs';
import { useTabInUrl } from '@/shared/composables/useTabInUrl';
import { TrainerCategory } from '@/shared/types/enums';
import type { TrainersIndexPageProps } from '../../../types/page-props/TrainersIndexPageProps';
import TrainerRow from './TrainerRow.vue';

const props = defineProps<{
  search: string;
}>();

const page = usePage<TrainersIndexPageProps>();

const tabs = [
  { value: 'all', label: 'All' },
  { value: TrainerCategory.TOWNSFOLK, label: 'Townsfolk' },
  { value: TrainerCategory.OUTDOORS, label: 'Outdoors' },
  { value: TrainerCategory.WATER, label: 'Water' },
  { value: TrainerCategory.FIGHTERS, label: 'Fighters' },
  { value: TrainerCategory.MYSTICS, label: 'Mystics' },
  { value: TrainerCategory.EXPERTS, label: 'Experts' },
] as const;

const selectedCategory = useTabInUrl(
  tabs.map((tab) => tab.value),
  'all',
  'category',
);

const shownTrainers = computed(() => {
  const searchedName = props.search.trim().toLowerCase();

  return page.props.trainers.filter(
    (trainer) =>
      (selectedCategory.value === 'all' ||
        trainer.category === selectedCategory.value) &&
      trainer.name.toLowerCase().includes(searchedName),
  );
});
</script>
