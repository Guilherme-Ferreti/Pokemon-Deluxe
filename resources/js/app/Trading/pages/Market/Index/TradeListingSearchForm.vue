<template>
  <form
    data-test="trade-listing-search-form"
    @submit.prevent="submitSearch"
  >
    <Card class="gap-3 p-4">
      <div class="flex gap-2">
        <AppInput
          v-model="search"
          type="search"
          name="search"
          placeholder="Search by species..."
          :icon="IconSearch"
          @keypress.enter.prevent="() => searchForm.isDirty && submitSearch()"
        />
        <TradeListingFiltersDialog
          v-model:types="searchForm.types"
          v-model:is-shiny="searchForm.isShiny"
          v-model:min-boost="searchForm.minBoost"
          v-model:min-level="searchForm.minLevel"
          @apply="submitSearch"
          @close="resetUnappliedChanges"
        />
      </div>
      <ul
        v-if="chips.length > 0"
        class="flex flex-wrap gap-1.5"
        data-test="trade-listing-search-form__filter-list"
      >
        <li
          v-for="chip in chips"
          :key="chip.key"
        >
          <Badge
            variant="secondary"
            class="gap-1 py-0.5 pr-0.5"
          >
            {{ chip.label }}
            <Button
              type="button"
              variant="ghost"
              size="icon-sm"
              class="size-5"
              :aria-label="`Remove filter ${chip.label}`"
              :data-test="`trade-listing-search-form__remove-${chip.key}-button`"
              @click="removeFilter(chip.key)"
            >
              <IconX />
            </Button>
          </Badge>
        </li>
      </ul>
    </Card>
  </form>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { IconSearch, IconX } from '@tabler/icons-vue';
import { computed } from 'vue';
import AppInput from '@/shared/components/form/AppInput.vue';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { Card } from '@/shared/components/ui/card';
import { useSearchForm } from '@/shared/composables/useSearchForm';
import { route } from '@/shared/types/helpers/route';
import type { TradeMarketIndexPageProps } from '../../../types/page-props/TradeMarketIndexPageProps';
import TradeListingFiltersDialog from './TradeListingFiltersDialog.vue';

const page = usePage<TradeMarketIndexPageProps>();

const { searchForm, submitSearch, resetUnappliedChanges } = useSearchForm(
  page.props.filters.active,
  route('trading.web.index'),
  ['listings', 'filters.active'],
);

const search = computed({
  get: () => searchForm.search ?? '',
  set: (value: string) => (searchForm.search = value),
});

const optionLabel = (
  options: { label: string; value: unknown }[],
  value: unknown,
) => options.find((option) => option.value === value)?.label ?? String(value);

const chips = computed(() => {
  const active = page.props.filters.active;
  const options = page.props.filters.options;

  return [
    ...active.types.map((type) => ({
      key: `type-${type}`,
      label: optionLabel(options.types, type),
    })),
    ...(active.isShiny ? [{ key: 'shiny', label: 'Shiny' }] : []),
    ...(active.minBoost === null
      ? []
      : [
          {
            key: 'min-boost',
            label: `Boost ${optionLabel(options.minBoost, active.minBoost)}`,
          },
        ]),
    ...(active.minLevel === null
      ? []
      : [
          {
            key: 'min-level',
            label: optionLabel(options.minLevel, active.minLevel),
          },
        ]),
  ];
});

const removeFilter = (key: string) => {
  if (key.startsWith('type-')) {
    searchForm.types = searchForm.types.filter(
      (type) => `type-${type}` !== key,
    );
  } else if (key === 'shiny') {
    searchForm.isShiny = false;
  } else if (key === 'min-boost') {
    searchForm.minBoost = null;
  } else if (key === 'min-level') {
    searchForm.minLevel = null;
  }

  submitSearch();
};
</script>
