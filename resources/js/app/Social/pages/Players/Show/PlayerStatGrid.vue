<template>
  <div
    class="grid gap-4 sm:grid-cols-3"
    data-test="player-stat-grid"
  >
    <Card class="gap-1.5 p-4">
      <span class="text-xs text-muted-foreground">Pokédex</span>
      <span
        class="text-2xl font-bold tabular-nums"
        data-test="player-stat-grid__pokedex-count"
      >
        {{ formatNumber(player.pokedexCount) }}
        <span class="text-base font-medium text-muted-foreground">
          / {{ formatNumber(player.speciesCount) }}
        </span>
      </span>
      <Progress
        class="h-1.5"
        aria-label="Pokédex completion"
        :model-value="pokedexPercentage"
      />
      <span class="text-xs text-muted-foreground tabular-nums">
        {{ pokedexPercentage }}% of every species
      </span>
    </Card>
    <Card class="gap-1.5 p-4">
      <span class="text-xs text-muted-foreground">Shinies</span>
      <span
        class="text-2xl font-bold tabular-nums"
        data-test="player-stat-grid__shiny-count"
      >
        {{ formatNumber(player.shinyCount) }}
      </span>
      <span class="text-xs text-muted-foreground">owned now</span>
    </Card>
    <Card class="gap-1.5 p-4">
      <span class="text-xs text-muted-foreground">Best Battle Tower floor</span>
      <span
        class="text-2xl font-bold tabular-nums"
        data-test="player-stat-grid__tower-floor"
      >
        {{
          player.bestTowerFloor > 0 ? formatNumber(player.bestTowerFloor) : '—'
        }}
      </span>
      <span class="text-xs text-muted-foreground">
        {{
          player.bestTowerFloor > 0 ? 'Highest floor won' : 'Not climbed yet'
        }}
      </span>
    </Card>
  </div>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Card } from '@/shared/components/ui/card';
import { Progress } from '@/shared/components/ui/progress';
import type { PlayerShowPageProps } from '../../../types/page-props/PlayerShowPageProps';

const page = usePage<PlayerShowPageProps>();

const player = computed(() => page.props.player);

const numberFormatter = new Intl.NumberFormat('en-US');

const formatNumber = (value: number) => numberFormatter.format(value);

const pokedexPercentage = computed(() =>
  player.value.speciesCount === 0
    ? 0
    : Math.round((player.value.pokedexCount / player.value.speciesCount) * 100),
);
</script>
