<template>
  <Dialog v-model:open="isOpen">
    <DialogScrollContent
      class="sm:max-w-xl"
      :data-test="`gym-challenge-dialog--${step}`"
    >
      <template v-if="step === 'details'">
        <DialogHeader class="flex-row items-center gap-3 text-left">
          <TrainerAvatar :trainer="gym" />
          <div class="flex flex-col gap-1">
            <DialogTitle>{{ gym.fullName }}</DialogTitle>
            <DialogDescription class="flex flex-wrap items-center gap-1.5">
              {{ gym.badgeName }}
              <PokemonTypeBadges :types="[gym.gymType ?? undefined]" />
            </DialogDescription>
          </div>
        </DialogHeader>
        <div class="flex flex-col gap-2">
          <strong class="text-sm">
            {{ gym.name }}'s team · {{ gym.teamSize }} Pokémon
          </strong>
          <ul class="flex flex-wrap gap-3">
            <li
              v-for="member in gym.team"
              :key="member.id"
              :class="
                cn(
                  'flex flex-col items-center gap-1 rounded-lg border p-2 text-center text-xs',
                  member.isShiny &&
                    'border-amber-400 ring-2 ring-amber-200 dark:border-amber-500 dark:ring-amber-900',
                )
              "
            >
              <SpeciesPortrait
                class="size-10"
                :url="member.portrait"
                :name="member.name"
              />
              <span class="font-medium">{{ member.name }}</span>
              <span class="text-muted-foreground tabular-nums">
                Lv {{ member.level }}
              </span>
            </li>
          </ul>
        </div>
        <p
          class="text-sm"
          data-test="gym-challenge-dialog--details__rule-indicator"
        >
          <strong>Rule:</strong> bring up to {{ gym.teamSize }} Pokémon from
          your party.
          <span class="text-muted-foreground tabular-nums">
            <template v-if="gym.isWon">
              Win: ₽ {{ gym.payout.toLocaleString('en-US') }}. You already have
              the {{ gym.badgeName }}.
            </template>
            <template v-else>
              Win: ₽ {{ gym.payout.toLocaleString('en-US') }} and the
              {{ gym.badgeName }}.
            </template>
          </span>
        </p>
        <DialogFooter>
          <DialogClose as-child>
            <Button
              type="button"
              variant="outline"
            >
              Close
            </Button>
          </DialogClose>
          <Button
            type="button"
            data-test="gym-challenge-dialog--details__challenge-button"
            :disabled="page.props.isBattleInProgress"
            @click="step = 'team'"
          >
            Challenge
          </Button>
        </DialogFooter>
      </template>
      <template v-else>
        <DialogHeader>
          <DialogTitle>Choose up to {{ gym.teamSize }} Pokémon</DialogTitle>
          <DialogDescription>
            <template v-if="page.props.party.length < gym.teamSize">
              You have {{ page.props.party.length }} Pokémon;
              {{ gym.name }} brings {{ gym.teamSize }}. You can still challenge
              with fewer. Pick them in the order they'll be sent out.
            </template>
            <template v-else>
              Pick in the order they'll be sent out. {{ gym.name }} brings
              {{ gym.teamSize }}, so you can bring up to {{ gym.teamSize }}.
            </template>
          </DialogDescription>
        </DialogHeader>
        <GymTeamPicker
          v-model="form.pokemonIds"
          :max-size="gym.teamSize"
        />
        <DialogFooter class="items-center sm:justify-between">
          <span
            class="text-sm text-muted-foreground tabular-nums"
            data-test="gym-challenge-dialog--team__chosen-count-indicator"
          >
            {{ form.pokemonIds.length }} / {{ gym.teamSize }} chosen
          </span>
          <div class="flex flex-wrap justify-end gap-2">
            <Button
              type="button"
              variant="outline"
              @click="step = 'details'"
            >
              Back
            </Button>
            <Button
              type="button"
              data-test="gym-challenge-dialog--team__challenge-button"
              :disabled="
                form.pokemonIds.length === 0 ||
                form.processing ||
                page.props.isBattleInProgress
              "
              @click="challengeOrConfirm"
            >
              Challenge
            </Button>
          </div>
        </DialogFooter>
      </template>
    </DialogScrollContent>
  </Dialog>
  <GymFewerPokemonDialog
    v-model:open="isFewerPokemonDialogOpen"
    :gym="gym"
    :chosen-count="form.pokemonIds.length"
    :is-request-running="form.processing"
    @confirm="challenge"
  />
</template>

<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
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
} from '@/shared/components/ui/dialog';
import { cn } from '@/shared/lib/utils';
import { route } from '@/shared/types/helpers/route';
import type {
  Gym,
  GymsIndexPageProps,
} from '../../../types/page-props/GymsIndexPageProps';
import GymFewerPokemonDialog from './GymFewerPokemonDialog.vue';
import GymTeamPicker from './GymTeamPicker.vue';

const props = defineProps<{
  gym: Gym;
}>();

const isOpen = defineModel<boolean>('open', { default: false });

const page = usePage<GymsIndexPageProps>();

const step = ref<'details' | 'team'>('details');

const isFewerPokemonDialogOpen = ref(false);

const form = useForm<{ pokemonIds: string[] }>({ pokemonIds: [] });

const challengeOrConfirm = () => {
  if (form.pokemonIds.length < props.gym.teamSize) {
    isFewerPokemonDialogOpen.value = true;

    return;
  }

  challenge();
};

const challenge = () => {
  form.post(route('trainers.web.gyms.challenge', { trainer: props.gym.id }), {
    onFinish: () => (isFewerPokemonDialogOpen.value = false),
  });
};
</script>
