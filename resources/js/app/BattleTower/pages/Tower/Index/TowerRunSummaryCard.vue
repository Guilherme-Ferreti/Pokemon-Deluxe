<template>
  <Card data-test="tower-run-summary-card">
    <CardHeader class="flex flex-col gap-1">
      <Badge
        v-if="run.isNewBest"
        variant="outline"
        class="self-start border-amber-300 bg-amber-100 text-amber-800 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-300"
        data-test="tower-run-summary-card__new-best-indicator"
      >
        <IconTrophy />
        New best floor!
      </Badge>
      <CardTitle
        class="text-xl"
        data-test="tower-run-summary-card__title"
      >
        <template v-if="isTopFloorWon">
          You reached the top of the Tower!
        </template>
        <template v-else>
          Run over at floor {{ run.floor.toLocaleString('en-US') }}
        </template>
      </CardTitle>
      <CardDescription>
        You climbed {{ run.floorsClimbed.toLocaleString('en-US') }}
        {{ run.floorsClimbed === 1 ? 'floor' : 'floors' }} and earned
        {{ run.battlePointsEarned.toLocaleString('en-US') }} Battle Points.
      </CardDescription>
    </CardHeader>
    <CardContent class="flex flex-col gap-4">
      <section
        class="flex flex-col gap-2"
        aria-labelledby="tower-run-summary-xp-title"
      >
        <h3
          id="tower-run-summary-xp-title"
          class="text-sm font-semibold"
        >
          XP from this run
        </h3>
        <ul
          class="grid grid-cols-1 gap-2 @2xl/main-content:grid-cols-2"
          data-test="tower-run-summary-card__xp-list"
        >
          <li
            v-for="(member, index) in run.team"
            :key="member.pokemonId"
            class="flex items-center gap-3 rounded-lg border px-3 py-2.5 text-sm"
            :data-test="`tower-run-summary-card__xp-${index + 1}-item`"
          >
            <SpeciesPortrait
              :class="
                cn(
                  'size-10 shrink-0',
                  member.isShiny && 'ring-2 ring-amber-300 dark:ring-amber-600',
                )
              "
              :url="member.portrait"
              :name="member.name"
            />
            <span
              class="flex min-w-0 flex-1 flex-wrap items-center gap-x-1.5 gap-y-1"
            >
              <PokemonDisplayName
                class="font-semibold wrap-anywhere"
                :name="member.name"
                :gender="member.gender"
              />
              <span
                class="font-semibold text-green-700 tabular-nums dark:text-green-400"
              >
                +{{ member.experienceEarned.toLocaleString('en-US') }} XP
              </span>
              <Badge
                v-if="
                  member.fromLevel !== null &&
                  member.toLevel !== null &&
                  member.toLevel > member.fromLevel
                "
                variant="outline"
                class="ml-auto rounded-md bg-card text-sm font-semibold"
              >
                Lv {{ member.fromLevel }} → {{ member.toLevel }}
              </Badge>
            </span>
          </li>
        </ul>
        <span class="text-xs text-muted-foreground">
          XP is saved up during the run and paid when it ends.
        </span>
      </section>
      <div class="flex flex-wrap items-center gap-2">
        <Button
          type="button"
          size="lg"
          data-test="tower-run-summary-card__start-new-run-button"
          @click="emit('start-new-run')"
        >
          Start a new run
        </Button>
        <Button
          as-child
          size="lg"
          variant="outline"
        >
          <Link :href="route('dashboard.web.home')">Back to Dashboard</Link>
        </Button>
      </div>
    </CardContent>
  </Card>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { IconTrophy } from '@tabler/icons-vue';
import { computed } from 'vue';
import PokemonDisplayName from '@/shared/components/game/PokemonDisplayName.vue';
import SpeciesPortrait from '@/shared/components/game/SpeciesPortrait.vue';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/shared/components/ui/card';
import { cn } from '@/shared/lib/utils';
import { route } from '@/shared/types/helpers/route';
import type {
  BattleTowerIndexPageProps,
  TowerEndedRun,
} from '../../../types/page-props/BattleTowerIndexPageProps';

const emit = defineEmits<{
  'start-new-run': [];
}>();

const page = usePage<BattleTowerIndexPageProps>();

const run = computed(() => page.props.endedRun as TowerEndedRun);

const isTopFloorWon = computed(
  () => run.value.floorsClimbed >= page.props.topFloor,
);
</script>
