<template>
  <Card data-test="latest-captures-card">
    <CardHeader>
      <CardTitle>Latest captures</CardTitle>
    </CardHeader>
    <CardContent>
      <Deferred data="latestCaptures">
        <template #fallback>
          <FeedSkeleton :rows="4" />
        </template>
        <ul
          v-if="captures.length > 0"
          class="flex flex-col divide-y"
        >
          <li
            v-for="capture in captures"
            :key="capture.id"
            class="flex items-center gap-3 py-2 text-sm"
            :data-test="`latest-captures-card__capture-${capture.id}-item`"
          >
            <SpeciesSprite
              class="size-8 shrink-0"
              :url="capture.portrait ?? ''"
              :name="capture.pokemonName"
            />
            <span class="flex-1">
              <PlayerNameLink
                :id="capture.playerId"
                :name="capture.playerName"
              />
              {{ capture.verb }}
              <strong>{{ capture.pokemonName }}</strong>
              Lv {{ capture.level }}
            </span>
            <span class="text-xs text-muted-foreground">
              {{ capture.capturedAgo }}
            </span>
          </li>
        </ul>
        <p
          v-else
          class="text-sm text-muted-foreground"
          data-test="latest-captures-card__empty-state"
        >
          No notable captures yet.
        </p>
      </Deferred>
    </CardContent>
  </Card>
</template>

<script setup lang="ts">
import { Deferred, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PlayerNameLink from '@/shared/components/game/PlayerNameLink.vue';
import SpeciesSprite from '@/shared/components/game/SpeciesSprite.vue';
import {
  Card,
  CardContent,
  CardHeader,
  CardTitle,
} from '@/shared/components/ui/card';
import type { DashboardPageProps } from '../../types/page-props/DashboardPageProps';
import FeedSkeleton from './FeedSkeleton.vue';

const page = usePage<DashboardPageProps>();

const captures = computed(() => page.props.latestCaptures ?? []);
</script>
