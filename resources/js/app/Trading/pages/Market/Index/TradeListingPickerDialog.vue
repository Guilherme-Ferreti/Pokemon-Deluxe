<template>
  <Dialog v-model:open="isOpen">
    <DialogContent
      class="max-h-[90vh] overflow-y-auto sm:max-w-2xl"
      data-test="trade-listing-picker-dialog"
    >
      <DialogHeader>
        <DialogTitle>New listing · choose a Pokémon</DialogTitle>
        <DialogDescription>
          Step 1 of 2. Locked Pokémon and Pokémon already in a trade can't be
          listed.
        </DialogDescription>
      </DialogHeader>
      <AppInput
        v-model="search"
        type="search"
        name="listableSearch"
        placeholder="Search your Pokémon..."
        :icon="IconSearch"
      />
      <AppEmptyState
        v-if="page.props.listablePokemon?.length === 0"
        title="No Pokémon found"
        description="Try another name."
        data-test="trade-listing-picker-dialog__empty-state"
        :icon="IconPokeball"
      />
      <ul
        v-else
        class="grid grid-cols-[repeat(auto-fill,minmax(10rem,1fr))] gap-2"
        data-test="trade-listing-picker-dialog__pokemon-list"
        :class="isLoading && 'opacity-60'"
      >
        <li
          v-for="pokemon in page.props.listablePokemon ?? []"
          :key="pokemon.id"
        >
          <button
            type="button"
            class="flex h-full w-full flex-col items-center gap-1 rounded-lg border bg-card p-3 text-center text-sm transition-colors not-disabled:hover:bg-muted disabled:opacity-50"
            :disabled="pokemon.untradeableReason !== null"
            :title="pokemon.untradeableReason ?? undefined"
            :data-test="`trade-listing-picker-dialog__pokemon-${pokemon.id}-button`"
            @click="$emit('pick', pokemon)"
          >
            <SpeciesPortrait
              class="size-10"
              :class="
                pokemon.isShiny && 'ring-2 ring-amber-300 dark:ring-amber-600'
              "
              :url="pokemon.portrait"
              :name="pokemon.name"
            />
            <PokemonDisplayName
              class="font-semibold wrap-anywhere"
              :name="pokemon.name"
              :gender="pokemon.gender"
            />
            <span
              class="text-xs text-muted-foreground tabular-nums"
              :data-test="`trade-listing-picker-dialog__pokemon-${pokemon.id}-status`"
            >
              {{
                pokemon.untradeableReason ??
                `Lv ${pokemon.level} · +${pokemon.boost}`
              }}
            </span>
          </button>
        </li>
      </ul>
      <DialogFooter>
        <DialogClose as-child>
          <Button
            type="button"
            variant="outline"
          >
            Cancel
          </Button>
        </DialogClose>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { IconPokeball, IconSearch } from '@tabler/icons-vue';
import { watchDebounced } from '@vueuse/core';
import { ref, watch } from 'vue';
import AppEmptyState from '@/shared/components/content/AppEmptyState.vue';
import AppInput from '@/shared/components/form/AppInput.vue';
import PokemonDisplayName from '@/shared/components/game/PokemonDisplayName.vue';
import SpeciesPortrait from '@/shared/components/game/SpeciesPortrait.vue';
import { Button } from '@/shared/components/ui/button';
import {
  Dialog,
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/shared/components/ui/dialog';
import type {
  ListablePokemon,
  TradeMarketIndexPageProps,
} from '../../../types/page-props/TradeMarketIndexPageProps';

defineEmits<{
  pick: [pokemon: ListablePokemon];
}>();

const isOpen = defineModel<boolean>('open', { default: false });

const page = usePage<TradeMarketIndexPageProps>();

const search = ref('');

const isLoading = ref(false);

const loadListablePokemon = () => {
  router.reload({
    only: ['listablePokemon'],
    data: { listableSearch: search.value.trim() },
    onStart: () => (isLoading.value = true),
    onFinish: () => (isLoading.value = false),
  });
};

watch(isOpen, (isNowOpen) => {
  if (!isNowOpen) {
    return;
  }

  if (search.value !== '') {
    search.value = '';
  } else if (page.props.listablePokemon === undefined) {
    loadListablePokemon();
  }
});

watchDebounced(search, loadListablePokemon, { debounce: 450 });
</script>
