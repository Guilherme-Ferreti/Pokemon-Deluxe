<template>
  <div
    class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 px-4 py-3"
    :data-test="`trainer-${trainer.id}-row`"
  >
    <div class="flex min-w-0 items-center gap-3">
      <TrainerAvatar :trainer="trainer" />
      <div class="flex min-w-0 flex-col gap-1">
        <span class="flex flex-wrap items-center gap-2">
          <span class="font-semibold">{{ trainer.fullName }}</span>
          <Badge
            v-if="trainer.hasShiny"
            variant="outline"
            class="border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-300"
          >
            Has a shiny
          </Badge>
        </span>
        <span class="text-sm text-muted-foreground tabular-nums">
          {{ trainer.teamSize }} Pokémon · Lv {{ levelRange }}
        </span>
        <PokemonTypeBadges :types="trainer.types" />
      </div>
    </div>
    <div class="ml-auto flex flex-wrap items-center justify-end gap-3">
      <div class="flex flex-col items-end">
        <MoneyAmount
          class="font-semibold"
          :amount="trainer.payout"
        />
        <span
          v-if="trainer.estimatedPayout < trainer.payout"
          class="text-xs text-muted-foreground"
          :data-test="`trainer-${trainer.id}-row__estimated-payout-indicator`"
        >
          You'd get about ₽
          {{ trainer.estimatedPayout.toLocaleString('en-US') }} (your team is
          stronger)
        </span>
      </div>
      <TrainerTeamDialog :trainer="trainer" />
      <TrainerChallengeButton
        variant="outline"
        :trainer="trainer"
        :test-id="`trainer-${trainer.id}-row__challenge-button`"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import MoneyAmount from '@/shared/components/game/MoneyAmount.vue';
import PokemonTypeBadges from '@/shared/components/game/PokemonTypeBadges.vue';
import TrainerAvatar from '@/shared/components/game/TrainerAvatar.vue';
import { Badge } from '@/shared/components/ui/badge';
import type { TrainerListItem } from '../../../types/page-props/TrainersIndexPageProps';
import TrainerChallengeButton from './TrainerChallengeButton.vue';
import TrainerTeamDialog from './TrainerTeamDialog.vue';

const props = defineProps<{
  trainer: TrainerListItem;
}>();

const levelRange = computed(() =>
  props.trainer.lowestLevel === props.trainer.highestLevel
    ? `${props.trainer.lowestLevel}`
    : `${props.trainer.lowestLevel}–${props.trainer.highestLevel}`,
);
</script>
