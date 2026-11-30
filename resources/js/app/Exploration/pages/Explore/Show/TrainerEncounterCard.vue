<template>
  <Card
    class="mx-auto w-full max-w-md items-center gap-4 px-6 text-center"
    data-test="trainer-encounter-card"
  >
    <div
      class="flex size-40 items-center justify-center rounded-full bg-muted text-muted-foreground"
      aria-hidden="true"
    >
      <IconUser class="size-16" />
    </div>
    <div class="flex flex-col items-center gap-2">
      <Badge variant="secondary">Trainer</Badge>
      <h2
        class="text-xl font-bold"
        data-test="trainer-encounter-card__title"
      >
        {{ encounter.name }} wants to battle!
      </h2>
      <ul
        class="flex flex-wrap justify-center gap-1.5"
        aria-label="Trainer's team"
      >
        <li
          v-for="(member, index) in encounter.team"
          :key="index"
          :class="
            cn(
              'rounded-lg border p-1',
              member.isShiny &&
                'border-amber-400 ring-1 ring-amber-200 dark:border-amber-500 dark:ring-amber-900',
            )
          "
        >
          <SpeciesPortrait
            class="size-10"
            :url="member.portrait"
            :name="member.name"
          />
        </li>
      </ul>
      <span
        class="text-sm text-muted-foreground tabular-nums"
        data-test="trainer-encounter-card__summary-indicator"
      >
        {{ encounter.teamSize }} Pokémon · Lv {{ levelRange }} · pays
        <MoneyAmount
          class="font-semibold text-foreground"
          :amount="encounter.payout"
        />
      </span>
    </div>
    <EncounterActions />
  </Card>
</template>

<script setup lang="ts">
import { IconUser } from '@tabler/icons-vue';
import { computed } from 'vue';
import MoneyAmount from '@/shared/components/game/MoneyAmount.vue';
import SpeciesPortrait from '@/shared/components/game/SpeciesPortrait.vue';
import { Badge } from '@/shared/components/ui/badge';
import { Card } from '@/shared/components/ui/card';
import { cn } from '@/shared/lib/utils';
import type { ExploreTrainerEncounter } from '../../../types/page-props/ExploreShowPageProps';
import EncounterActions from './EncounterActions.vue';

const props = defineProps<{
  encounter: ExploreTrainerEncounter;
}>();

const levelRange = computed(() =>
  props.encounter.lowestLevel === props.encounter.highestLevel
    ? `${props.encounter.lowestLevel}`
    : `${props.encounter.lowestLevel}–${props.encounter.highestLevel}`,
);
</script>
