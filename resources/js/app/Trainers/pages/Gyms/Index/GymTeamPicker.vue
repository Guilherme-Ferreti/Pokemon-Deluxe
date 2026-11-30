<template>
  <ul
    v-if="page.props.party.length > 0"
    class="flex flex-col gap-1.5"
    data-test="gym-team-picker"
  >
    <li
      v-for="pokemon in page.props.party"
      :key="pokemon.id"
    >
      <Field
        orientation="horizontal"
        :data-state="isPicked(pokemon.id) ? 'checked' : 'unchecked'"
        :data-disabled="isDisabled(pokemon.id) ? '' : undefined"
        :class="
          cn(
            'min-h-10 items-center gap-3 rounded-lg border bg-card p-3 transition-colors duration-200 motion-reduce:transition-none',
            'data-[state=unchecked]:not-data-disabled:hover:bg-muted',
            'data-[state=checked]:bg-muted data-[state=checked]:ring-1 data-[state=checked]:ring-primary',
            'data-disabled:opacity-50',
          )
        "
      >
        <Checkbox
          :id="`gym-team-picker-${pokemon.id}`"
          class="size-6 rounded-full"
          :model-value="isPicked(pokemon.id)"
          :disabled="isDisabled(pokemon.id)"
          :aria-label="`Pick ${pokemon.name}`"
          :data-test="`gym-team-picker__pokemon-${pokemon.id}-checkbox`"
          @update:model-value="togglePick(pokemon.id)"
        >
          <span class="text-xs font-bold tabular-nums">
            {{ pickedIds.indexOf(pokemon.id) + 1 }}
          </span>
        </Checkbox>
        <FieldLabel
          :for="`gym-team-picker-${pokemon.id}`"
          :class="
            cn(
              'flex flex-1 cursor-pointer items-center gap-3 font-normal',
              isDisabled(pokemon.id) && 'cursor-not-allowed',
            )
          "
        >
          <SpeciesPortrait
            :class="
              cn(
                'size-8',
                pokemon.isShiny && 'ring-2 ring-amber-300 dark:ring-amber-600',
              )
            "
            :url="pokemon.portrait"
            :name="pokemon.name"
          />
          <span class="flex flex-col">
            <PokemonDisplayName
              class="font-semibold"
              :name="pokemon.name"
              :gender="pokemon.gender"
            />
            <span class="text-xs text-muted-foreground tabular-nums">
              Lv {{ pokemon.level }}
            </span>
          </span>
        </FieldLabel>
      </Field>
    </li>
  </ul>
  <AppEmptyState
    v-else
    title="Your party is empty"
    description="Add Pokémon to your party to challenge a gym."
  />
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AppEmptyState from '@/shared/components/content/AppEmptyState.vue';
import PokemonDisplayName from '@/shared/components/game/PokemonDisplayName.vue';
import SpeciesPortrait from '@/shared/components/game/SpeciesPortrait.vue';
import { Checkbox } from '@/shared/components/ui/checkbox';
import { Field, FieldLabel } from '@/shared/components/ui/field';
import { cn } from '@/shared/lib/utils';
import type { GymsIndexPageProps } from '../../../types/page-props/GymsIndexPageProps';

const props = defineProps<{
  maxSize: number;
}>();

const pickedIds = defineModel<string[]>({ required: true });

const page = usePage<GymsIndexPageProps>();

const isPicked = (pokemonId: string) => pickedIds.value.includes(pokemonId);

const isDisabled = (pokemonId: string) =>
  !isPicked(pokemonId) && pickedIds.value.length >= props.maxSize;

const togglePick = (pokemonId: string) => {
  pickedIds.value = isPicked(pokemonId)
    ? pickedIds.value.filter((pickedId) => pickedId !== pokemonId)
    : [...pickedIds.value, pokemonId];
};
</script>
