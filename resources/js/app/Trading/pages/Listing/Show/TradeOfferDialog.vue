<template>
  <Dialog v-model:open="isOpen">
    <DialogTrigger as-child>
      <Button
        type="button"
        data-test="trade-offer-dialog__open-button"
      >
        Make an offer
      </Button>
    </DialogTrigger>
    <DialogContent
      class="max-h-[90vh] overflow-y-auto sm:max-w-2xl"
      data-test="trade-offer-dialog"
    >
      <DialogHeader>
        <DialogTitle>
          Make an offer for {{ page.props.listing.pokemon.name }}
        </DialogTitle>
        <DialogDescription>
          <template v-if="page.props.listing.lookingFor">
            {{ page.props.listing.sellerName }} is looking for:
            {{ page.props.listing.lookingFor }}.
          </template>
          Up to {{ page.props.offerLimits.maxPokemon }} Pokémon and
          {{ page.props.offerLimits.maxItems }} different items. They're set
          aside until the offer ends.
        </DialogDescription>
      </DialogHeader>
      <Tabs
        v-model="selectedTab"
        class="gap-3"
      >
        <TabsList>
          <TabsTrigger
            value="pokemon"
            data-test="trade-offer-dialog__pokemon-tab"
          >
            Pokémon
          </TabsTrigger>
          <TabsTrigger
            value="items"
            data-test="trade-offer-dialog__items-tab"
          >
            Items
          </TabsTrigger>
        </TabsList>
        <TabsContent
          value="pokemon"
          class="flex flex-col gap-3"
        >
          <AppInput
            v-model="pokemonSearch"
            type="search"
            name="offerableSearch"
            placeholder="Search your Pokémon..."
            :icon="IconSearch"
          />
          <p
            v-if="page.props.offerablePokemon?.length === 0"
            class="text-sm text-muted-foreground"
          >
            No Pokémon match your search.
          </p>
          <ul
            v-else
            class="grid grid-cols-[repeat(auto-fill,minmax(10rem,1fr))] gap-2"
            :class="isLoadingPokemon && 'opacity-60'"
          >
            <li
              v-for="pokemon in page.props.offerablePokemon ?? []"
              :key="pokemon.id"
            >
              <button
                type="button"
                class="flex h-full w-full flex-col items-center gap-1 rounded-lg border bg-card p-3 text-center text-sm transition-colors not-disabled:hover:bg-muted disabled:opacity-50 aria-pressed:bg-muted aria-pressed:ring-1 aria-pressed:ring-primary"
                :aria-pressed="isPicked(pokemon.id)"
                :disabled="
                  pokemon.untradeableReason !== null ||
                  (!isPicked(pokemon.id) && isPokemonLimitReached)
                "
                :title="pokemon.untradeableReason ?? undefined"
                :data-test="`trade-offer-dialog__pokemon-${pokemon.id}-button`"
                @click="togglePokemon(pokemon)"
              >
                <SpeciesPortrait
                  class="size-10"
                  :class="
                    pokemon.isShiny &&
                    'ring-2 ring-amber-300 dark:ring-amber-600'
                  "
                  :url="pokemon.portrait"
                  :name="pokemon.name"
                />
                <PokemonDisplayName
                  class="font-semibold wrap-anywhere"
                  :name="pokemon.name"
                  :gender="pokemon.gender"
                />
                <span class="text-xs text-muted-foreground tabular-nums">
                  {{
                    pokemon.untradeableReason ??
                    `Lv ${pokemon.level} · +${pokemon.boost}`
                  }}
                </span>
              </button>
            </li>
          </ul>
        </TabsContent>
        <TabsContent
          value="items"
          class="flex flex-col gap-3"
        >
          <AppInput
            v-model="itemSearch"
            type="search"
            name="itemSearch"
            placeholder="Search your items..."
            :icon="IconSearch"
          />
          <p
            v-if="
              page.props.offerableItems !== undefined &&
              visibleItems.length === 0
            "
            class="text-sm text-muted-foreground"
          >
            No items match your search.
          </p>
          <ul
            v-else
            class="flex flex-col divide-y"
          >
            <li
              v-for="item in visibleItems"
              :key="item.inventoryItemId"
              class="flex items-center gap-3 py-2"
            >
              <ItemSprite
                class="size-8"
                :url="item.sprite"
                :name="item.name"
              />
              <span class="flex flex-1 flex-col text-sm">
                <strong>{{ item.name }}</strong>
                <span class="text-xs text-muted-foreground tabular-nums">
                  You own {{ item.quantity }}
                </span>
              </span>
              <InputGroup class="w-32">
                <InputGroupAddon align="inline-start">
                  <InputGroupButton
                    size="icon-xs"
                    aria-label="Fewer"
                    :disabled="quantityOf(item) <= 0"
                    :data-test="`trade-offer-dialog__item-${item.inventoryItemId}-fewer-button`"
                    @click="setQuantity(item, quantityOf(item) - 1)"
                  >
                    <IconMinus />
                  </InputGroupButton>
                </InputGroupAddon>
                <InputGroupInput
                  type="number"
                  class="text-center"
                  min="0"
                  :max="item.quantity"
                  :aria-label="`${item.name} to offer`"
                  :model-value="quantityOf(item)"
                  :data-test="`trade-offer-dialog__item-${item.inventoryItemId}-quantity-input`"
                  @update:model-value="setQuantity(item, Number($event))"
                />
                <InputGroupAddon align="inline-end">
                  <InputGroupButton
                    size="icon-xs"
                    aria-label="More"
                    :disabled="
                      quantityOf(item) >= item.quantity ||
                      (quantityOf(item) === 0 && isItemLimitReached)
                    "
                    :data-test="`trade-offer-dialog__item-${item.inventoryItemId}-more-button`"
                    @click="setQuantity(item, quantityOf(item) + 1)"
                  >
                    <IconPlus />
                  </InputGroupButton>
                </InputGroupAddon>
              </InputGroup>
            </li>
          </ul>
        </TabsContent>
      </Tabs>
      <div
        class="flex flex-col gap-1 rounded-lg bg-muted p-3 text-sm"
        data-test="trade-offer-dialog__summary"
      >
        <strong>Your offer</strong>
        <span v-if="summary">{{ summary }}</span>
        <span
          v-else
          class="text-muted-foreground"
        >
          Pick at least one Pokémon or item.
        </span>
      </div>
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
          data-test="trade-offer-dialog__send-button"
          :disabled="summary === '' || isRequestRunning"
          @click="sendOffer"
        >
          Send offer
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { IconMinus, IconPlus, IconSearch } from '@tabler/icons-vue';
import { watchDebounced } from '@vueuse/core';
import { computed, ref, watch } from 'vue';
import AppInput from '@/shared/components/form/AppInput.vue';
import ItemSprite from '@/shared/components/game/ItemSprite.vue';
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
  DialogTrigger,
} from '@/shared/components/ui/dialog';
import {
  InputGroup,
  InputGroupAddon,
  InputGroupButton,
  InputGroupInput,
} from '@/shared/components/ui/input-group';
import {
  Tabs,
  TabsContent,
  TabsList,
  TabsTrigger,
} from '@/shared/components/ui/tabs';
import { useIsRequestRunning } from '@/shared/composables/useIsRequestRunning';
import { route } from '@/shared/types/helpers/route';
import type {
  TradeCandidateItem,
  TradeListingShowPageProps,
} from '../../../types/page-props/TradeListingShowPageProps';
import type { TradeCandidatePokemon } from '../../../types/PokemonToList';

const page = usePage<TradeListingShowPageProps>();

const isOpen = ref(false);

const selectedTab = ref<'pokemon' | 'items'>('pokemon');

const pokemonSearch = ref('');

const itemSearch = ref('');

const isLoadingPokemon = ref(false);

const pickedPokemon = ref<TradeCandidatePokemon[]>([]);

const itemQuantities = ref<Record<string, number>>({});

const isRequestRunning = useIsRequestRunning();

const isPicked = (pokemonId: string) =>
  pickedPokemon.value.some((pokemon) => pokemon.id === pokemonId);

const isPokemonLimitReached = computed(
  () => pickedPokemon.value.length >= page.props.offerLimits.maxPokemon,
);

const offeredItems = computed(() =>
  (page.props.offerableItems ?? []).filter((item) => quantityOf(item) > 0),
);

const isItemLimitReached = computed(
  () => offeredItems.value.length >= page.props.offerLimits.maxItems,
);

const visibleItems = computed(() => {
  const term = itemSearch.value.trim().toLowerCase();

  return (page.props.offerableItems ?? []).filter((item) =>
    item.name.toLowerCase().includes(term),
  );
});

const summary = computed(() =>
  [
    ...pickedPokemon.value.map(
      (pokemon) => `${pokemon.name} (Lv ${pokemon.level}, +${pokemon.boost})`,
    ),
    ...offeredItems.value.map((item) => `${quantityOf(item)} × ${item.name}`),
  ].join(' · '),
);

function quantityOf(item: TradeCandidateItem) {
  return itemQuantities.value[item.inventoryItemId] ?? 0;
}

const setQuantity = (item: TradeCandidateItem, quantity: number) => {
  itemQuantities.value = {
    ...itemQuantities.value,
    [item.inventoryItemId]: Math.min(Math.max(quantity || 0, 0), item.quantity),
  };
};

const togglePokemon = (pokemon: TradeCandidatePokemon) => {
  pickedPokemon.value = isPicked(pokemon.id)
    ? pickedPokemon.value.filter((picked) => picked.id !== pokemon.id)
    : [...pickedPokemon.value, pokemon];
};

const loadCandidates = (only: ('offerablePokemon' | 'offerableItems')[]) => {
  router.reload({
    only,
    data: { offerableSearch: pokemonSearch.value.trim() },
    onStart: () => (isLoadingPokemon.value = true),
    onFinish: () => (isLoadingPokemon.value = false),
  });
};

const sendOffer = () => {
  router.post(
    route('trading.web.offers.store', { listing: page.props.listing.id }),
    {
      pokemonIds: pickedPokemon.value.map((pokemon) => pokemon.id),
      items: offeredItems.value.map((item) => ({
        inventoryItemId: item.inventoryItemId,
        quantity: quantityOf(item),
      })),
    },
    {
      preserveScroll: true,
      onSuccess: () => (isOpen.value = false),
    },
  );
};

watch(isOpen, (isNowOpen) => {
  if (!isNowOpen) {
    return;
  }

  pickedPokemon.value = [];
  itemQuantities.value = {};
  itemSearch.value = '';
  selectedTab.value = 'pokemon';

  if (pokemonSearch.value !== '') {
    pokemonSearch.value = '';
  }

  loadCandidates(['offerablePokemon', 'offerableItems']);
});

watchDebounced(pokemonSearch, () => loadCandidates(['offerablePokemon']), {
  debounce: 450,
});
</script>
