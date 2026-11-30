<template>
  <Card data-test="tower-lobby-card">
    <CardHeader class="flex flex-wrap items-start justify-between gap-2">
      <div class="flex flex-col gap-1">
        <CardTitle>Your team</CardTitle>
        <CardDescription>
          Pick {{ page.props.teamSize }} Pokémon from your party or Box, in
          sending-out order; drag or use the arrows to change it. The run uses
          them as they are when it starts.
        </CardDescription>
      </div>
      <Button
        type="button"
        variant="outline"
        data-test="tower-lobby-card__choose-team-button"
        @click="isPickerOpen = true"
      >
        Choose your team
      </Button>
    </CardHeader>
    <CardContent class="flex flex-col gap-4">
      <ol
        class="grid grid-cols-1 gap-2 @2xl/main-content:grid-cols-2"
        aria-label="Your team in sending-out order"
      >
        <TowerTeamSlot
          v-for="(member, index) in team"
          :key="member.id"
          :test-id="`tower-lobby-card__slot-${index + 1}-item`"
          :name="member.name"
          :portrait="member.portrait"
          :is-shiny="member.isShiny"
          :position="index + 1"
          :is-last="index === team.length - 1"
          :is-lead="index === 0"
          :can-reorder="!form.processing"
          @move-earlier="moveMember(index, index - 1)"
          @move-later="moveMember(index, index + 1)"
          @drag-start="draggedIndex = index"
          @drag-end="draggedIndex = null"
          @drop="dropOn(index)"
        >
          <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <PokemonDisplayName
              class="text-sm font-semibold wrap-anywhere"
              :name="member.name"
              :gender="member.gender"
            />
            <span class="text-xs text-muted-foreground tabular-nums">
              Lv {{ member.level }}
            </span>
            <Badge v-if="index === 0">Leads</Badge>
          </span>
        </TowerTeamSlot>
        <li
          v-for="emptySlot in emptySlotCount"
          :key="`empty-${emptySlot}`"
          class="flex min-h-16 items-center justify-center rounded-lg border border-dashed bg-muted/30 p-2 text-sm text-muted-foreground"
        >
          Empty slot
        </li>
      </ol>
      <div class="flex flex-wrap items-center gap-3">
        <Button
          type="button"
          size="lg"
          data-test="tower-lobby-card__start-run-button"
          :disabled="team.length !== page.props.teamSize || form.processing"
          @click="startRun"
        >
          Start run
        </Button>
        <span class="text-sm text-muted-foreground">
          No healing between floors, except at checkpoints (floors 10, 25, 45,
          70, 100…).
        </span>
      </div>
    </CardContent>
    <TowerTeamPickerDialog
      v-model:open="isPickerOpen"
      v-model:team="team"
    />
  </Card>
</template>

<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import PokemonDisplayName from '@/shared/components/game/PokemonDisplayName.vue';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/shared/components/ui/card';
import { route } from '@/shared/types/helpers/route';
import { useTowerTeamReorder } from '../../../composables/useTowerTeamReorder';
import type {
  BattleTowerIndexPageProps,
  TowerPickablePokemon,
} from '../../../types/page-props/BattleTowerIndexPageProps';
import TowerTeamPickerDialog from './TowerTeamPickerDialog.vue';
import TowerTeamSlot from './TowerTeamSlot.vue';

const page = usePage<BattleTowerIndexPageProps>();

const team = ref<TowerPickablePokemon[]>([]);

const isPickerOpen = ref(false);

const form = useForm({ pokemonIds: [] as string[] });

const emptySlotCount = computed(() =>
  Math.max(0, page.props.teamSize - team.value.length),
);

const { draggedIndex, moveMember, dropOn } = useTowerTeamReorder(
  () => team.value,
  (reorderedTeam) => (team.value = reorderedTeam),
);

const startRun = () => {
  form
    .transform(() => ({ pokemonIds: team.value.map((member) => member.id) }))
    .post(route('battle-tower.web.runs.store'));
};
</script>
