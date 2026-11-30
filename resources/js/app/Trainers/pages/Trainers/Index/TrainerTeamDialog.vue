<template>
  <Dialog>
    <DialogTrigger as-child>
      <Button
        type="button"
        variant="ghost"
        :aria-label="`View ${trainer.fullName}'s team`"
        :data-test="`trainer-${trainer.id}-team-dialog__open-button`"
      >
        <IconEye />
        Team
      </Button>
    </DialogTrigger>
    <DialogScrollContent
      class="sm:max-w-xl"
      :data-test="`trainer-${trainer.id}-team-dialog`"
    >
      <DialogHeader class="flex-row items-center gap-3 text-left">
        <TrainerAvatar :trainer="trainer" />
        <div class="flex flex-col gap-0.5">
          <DialogTitle>{{ trainer.fullName }}'s team</DialogTitle>
          <DialogDescription class="tabular-nums">
            {{ trainer.teamSize }} Pokémon · pays ₽
            {{ trainer.payout.toLocaleString('en-US') }}
          </DialogDescription>
        </div>
      </DialogHeader>
      <ul class="grid grid-cols-[repeat(auto-fill,minmax(9rem,1fr))] gap-2">
        <li
          v-for="member in trainer.team"
          :key="member.id"
          :class="
            cn(
              'flex flex-col items-center gap-1 rounded-lg border p-3 text-center',
              member.isShiny &&
                'border-amber-400 ring-2 ring-amber-200 dark:border-amber-500 dark:ring-amber-900',
            )
          "
          :data-test="`trainer-${trainer.id}-team-dialog__member-${member.id}-item`"
        >
          <SpeciesPortrait
            class="size-10"
            :url="member.portrait"
            :name="member.name"
          />
          <span class="text-sm font-semibold">{{ member.name }}</span>
          <span class="text-xs text-muted-foreground tabular-nums">
            Lv {{ member.level }}
          </span>
          <PokemonTypeBadges :types="member.types" />
        </li>
      </ul>
      <DialogFooter>
        <DialogClose as-child>
          <Button
            type="button"
            variant="outline"
          >
            Close
          </Button>
        </DialogClose>
        <TrainerChallengeButton
          variant="default"
          :trainer="trainer"
          :test-id="`trainer-${trainer.id}-team-dialog__challenge-button`"
        />
      </DialogFooter>
    </DialogScrollContent>
  </Dialog>
</template>

<script setup lang="ts">
import { IconEye } from '@tabler/icons-vue';
import PokemonTypeBadges from '@/shared/components/game/PokemonTypeBadges.vue';
import SpeciesPortrait from '@/shared/components/game/SpeciesPortrait.vue';
import TrainerAvatar from '@/shared/components/game/TrainerAvatar.vue';
import { Button } from '@/shared/components/ui/button';
import {
  Dialog,
  DialogClose,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogScrollContent,
  DialogTitle,
  DialogTrigger,
} from '@/shared/components/ui/dialog';
import { cn } from '@/shared/lib/utils';
import type { TrainerListItem } from '../../../types/page-props/TrainersIndexPageProps';
import TrainerChallengeButton from './TrainerChallengeButton.vue';

defineProps<{
  trainer: TrainerListItem;
}>();
</script>
