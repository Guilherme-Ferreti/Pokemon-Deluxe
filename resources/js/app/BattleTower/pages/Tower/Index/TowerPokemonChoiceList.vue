<template>
  <ul
    class="grid grid-cols-[repeat(auto-fill,minmax(11rem,1fr))] gap-2"
    data-test="tower-pokemon-choice-list"
  >
    <li
      v-for="member in pokemon"
      :key="member.id"
    >
      <Field
        orientation="horizontal"
        :data-state="isPicked(member.id) ? 'checked' : 'unchecked'"
        :data-disabled="isDisabled(member.id) ? '' : undefined"
        :class="
          cn(
            'min-h-16 items-center gap-3 rounded-lg border bg-card p-3 transition-colors duration-200 motion-reduce:transition-none',
            'data-[state=unchecked]:not-data-disabled:hover:bg-muted',
            'data-[state=checked]:bg-muted data-[state=checked]:ring-1 data-[state=checked]:ring-primary',
            'data-disabled:opacity-50',
          )
        "
      >
        <Checkbox
          :id="`tower-pokemon-choice-${member.id}`"
          class="size-6 rounded-full"
          :model-value="isPicked(member.id)"
          :disabled="isDisabled(member.id)"
          :aria-label="`Pick ${member.name}`"
          :data-test="`tower-pokemon-choice-list__pokemon-${member.id}-checkbox`"
          @update:model-value="emit('toggle', member)"
        >
          <span class="text-xs font-bold tabular-nums">
            {{ pickedIds.indexOf(member.id) + 1 }}
          </span>
        </Checkbox>
        <FieldLabel
          :for="`tower-pokemon-choice-${member.id}`"
          :class="
            cn(
              'flex min-w-0 flex-1 cursor-pointer items-center gap-2 font-normal',
              isDisabled(member.id) && 'cursor-not-allowed',
            )
          "
        >
          <SpeciesPortrait
            :class="
              cn(
                'size-8 shrink-0',
                member.isShiny && 'ring-2 ring-amber-300 dark:ring-amber-600',
              )
            "
            :url="member.portrait"
            :name="member.name"
          />
          <span class="flex min-w-0 flex-col">
            <PokemonDisplayName
              class="font-semibold wrap-anywhere"
              :name="member.name"
              :gender="member.gender"
            />
            <span class="text-xs text-muted-foreground tabular-nums">
              Lv {{ member.level }}
            </span>
          </span>
        </FieldLabel>
      </Field>
    </li>
  </ul>
</template>

<script setup lang="ts">
import PokemonDisplayName from '@/shared/components/game/PokemonDisplayName.vue';
import SpeciesPortrait from '@/shared/components/game/SpeciesPortrait.vue';
import { Checkbox } from '@/shared/components/ui/checkbox';
import { Field, FieldLabel } from '@/shared/components/ui/field';
import { cn } from '@/shared/lib/utils';
import type { TowerPickablePokemon } from '../../../types/page-props/BattleTowerIndexPageProps';

const props = defineProps<{
  pokemon: TowerPickablePokemon[];
  pickedIds: string[];
  maxSize: number;
}>();

const emit = defineEmits<{
  toggle: [pokemon: TowerPickablePokemon];
}>();

const isPicked = (pokemonId: string) => props.pickedIds.includes(pokemonId);

const isDisabled = (pokemonId: string) =>
  !isPicked(pokemonId) && props.pickedIds.length >= props.maxSize;
</script>
