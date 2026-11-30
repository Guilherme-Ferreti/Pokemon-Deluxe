<template>
  <Dialog v-model:open="isOpen">
    <DialogScrollContent
      class="sm:max-w-2xl"
      data-test="tower-team-picker-dialog"
    >
      <DialogHeader>
        <DialogTitle>Choose {{ page.props.teamSize }} Pokémon</DialogTitle>
        <DialogDescription
          class="tabular-nums"
          data-test="tower-team-picker-dialog__count-indicator"
        >
          {{ pickedPokemon.length }} / {{ page.props.teamSize }} chosen
        </DialogDescription>
      </DialogHeader>
      <Tabs
        v-model="selectedTab"
        class="gap-3"
      >
        <TabsList>
          <TabsTrigger
            value="party"
            data-test="tower-team-picker-dialog__party-button"
          >
            Party
          </TabsTrigger>
          <TabsTrigger
            value="box"
            data-test="tower-team-picker-dialog__box-button"
          >
            Box
          </TabsTrigger>
        </TabsList>
        <InputGroup>
          <InputGroupAddon>
            <IconSearch />
          </InputGroupAddon>
          <InputGroupInput
            v-model="search"
            type="search"
            aria-label="Search your Pokémon"
            placeholder="Search your Pokémon"
            autocomplete="off"
            data-test="tower-team-picker-dialog__search-input"
          />
        </InputGroup>
        <TabsContent value="party">
          <TowerPokemonChoiceList
            v-if="filteredParty.length > 0"
            :pokemon="filteredParty"
            :picked-ids="pickedIds"
            :max-size="page.props.teamSize"
            @toggle="togglePick"
          />
          <AppEmptyState
            v-else
            title="No party Pokémon found"
            description="Try another name, or look in your Box."
          />
        </TabsContent>
        <TabsContent value="box">
          <div
            v-if="page.props.boxPokemon === undefined || isLoadingBox"
            class="grid grid-cols-[repeat(auto-fill,minmax(11rem,1fr))] gap-2"
          >
            <Skeleton
              v-for="placeholder in 6"
              :key="placeholder"
              class="h-16 rounded-lg"
            />
          </div>
          <template v-else-if="page.props.boxPokemon.length > 0">
            <TowerPokemonChoiceList
              :pokemon="page.props.boxPokemon"
              :picked-ids="pickedIds"
              :max-size="page.props.teamSize"
              @toggle="togglePick"
            />
            <p
              v-if="page.props.boxPokemon.length >= page.props.boxPickerSize"
              class="mt-2 text-sm text-muted-foreground"
            >
              Showing your {{ page.props.boxPickerSize }} highest-level matches.
              Search by name to find others.
            </p>
          </template>
          <AppEmptyState
            v-else
            title="No Box Pokémon found"
            description="Try another name, or pick from your party."
          />
        </TabsContent>
      </Tabs>
      <DialogFooter>
        <DialogClose as-child>
          <Button
            type="button"
            variant="outline"
          >
            Cancel
          </Button>
        </DialogClose>
        <Button
          type="button"
          data-test="tower-team-picker-dialog__use-team-button"
          :disabled="pickedPokemon.length !== page.props.teamSize"
          @click="useTeam"
        >
          Use this team
        </Button>
      </DialogFooter>
    </DialogScrollContent>
  </Dialog>
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { IconSearch } from '@tabler/icons-vue';
import { watchDebounced } from '@vueuse/core';
import { computed, ref, watch } from 'vue';
import AppEmptyState from '@/shared/components/content/AppEmptyState.vue';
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
import {
  InputGroup,
  InputGroupAddon,
  InputGroupInput,
} from '@/shared/components/ui/input-group';
import { Skeleton } from '@/shared/components/ui/skeleton';
import {
  Tabs,
  TabsContent,
  TabsList,
  TabsTrigger,
} from '@/shared/components/ui/tabs';
import type {
  BattleTowerIndexPageProps,
  TowerPickablePokemon,
} from '../../../types/page-props/BattleTowerIndexPageProps';
import TowerPokemonChoiceList from './TowerPokemonChoiceList.vue';

const isOpen = defineModel<boolean>('open', { required: true });

const team = defineModel<TowerPickablePokemon[]>('team', { required: true });

const page = usePage<BattleTowerIndexPageProps>();

const selectedTab = ref<'party' | 'box'>('party');

const search = ref('');

const pickedPokemon = ref<TowerPickablePokemon[]>([]);

const isLoadingBox = ref(false);

const pickedIds = computed(() =>
  pickedPokemon.value.map((pokemon) => pokemon.id),
);

const filteredParty = computed(() => {
  const term = search.value.trim().toLowerCase();

  return page.props.party.filter((pokemon) =>
    pokemon.name.toLowerCase().includes(term),
  );
});

const loadBoxPokemon = () => {
  router.reload({
    only: ['boxPokemon'],
    data: { boxSearch: search.value.trim() },
    onStart: () => (isLoadingBox.value = true),
    onFinish: () => (isLoadingBox.value = false),
  });
};

const togglePick = (pokemon: TowerPickablePokemon) => {
  if (pickedIds.value.includes(pokemon.id)) {
    pickedPokemon.value = pickedPokemon.value.filter(
      (picked) => picked.id !== pokemon.id,
    );

    return;
  }

  if (pickedPokemon.value.length < page.props.teamSize) {
    pickedPokemon.value = [...pickedPokemon.value, pokemon];
  }
};

const useTeam = () => {
  team.value = pickedPokemon.value;

  isOpen.value = false;
};

watch(isOpen, (isNowOpen) => {
  if (isNowOpen) {
    pickedPokemon.value = [...team.value];
    search.value = '';
    selectedTab.value = 'party';
  }
});

watch(selectedTab, (tab) => {
  if (tab === 'box' && page.props.boxPokemon === undefined) {
    loadBoxPokemon();
  }
});

watchDebounced(
  search,
  () => {
    if (selectedTab.value === 'box') {
      loadBoxPokemon();
    }
  },
  { debounce: 450 },
);
</script>
