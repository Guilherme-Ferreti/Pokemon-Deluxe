<template>
  <AppSearchFiltersDialog
    tooltip-text="Filters"
    dialog-title="Filters"
    dialog-description="Narrow the market down to the Pokémon you want."
    :active-filters-count="activeFiltersCount"
    @reset="(resetFilters(), nextTick(() => $emit('apply')))"
    @close="$emit('close')"
    @apply="$emit('apply')"
  >
    <AppCheckboxGroup title="By type:">
      <AppCheckbox
        v-for="option in page.props.filters.options.types"
        :key="option.value"
        v-model="selectedTypes"
        name="types[]"
        :label="option.label"
        :value="option.value"
        :disabled="
          selectedTypes.length >= 2 && !selectedTypes.includes(option.value)
        "
      />
    </AppCheckboxGroup>
    <AppCheckboxGroup title="Shine:">
      <AppCheckbox
        v-model="isShiny"
        name="isShiny"
        label="Shiny only"
      />
    </AppCheckboxGroup>
    <div class="grid gap-4 sm:grid-cols-2">
      <AppSelect
        v-model="minBoostChoice"
        name="minBoost"
        label="Minimum boost"
        placeholder="Any"
        :options="[
          { label: 'Any', value: 0 },
          ...page.props.filters.options.minBoost,
        ]"
      />
      <AppSelect
        v-model="minLevelChoice"
        name="minLevel"
        label="Minimum level"
        placeholder="Any"
        :options="[
          { label: 'Any', value: 0 },
          ...page.props.filters.options.minLevel,
        ]"
      />
    </div>
  </AppSearchFiltersDialog>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, nextTick } from 'vue';
import AppCheckbox from '@/shared/components/form/AppCheckbox.vue';
import AppCheckboxGroup from '@/shared/components/form/AppCheckboxGroup.vue';
import AppSelect from '@/shared/components/form/AppSelect.vue';
import AppSearchFiltersDialog from '@/shared/components/list/AppSearchFiltersDialog.vue';
import type {
  TradeListingFilters,
  TradeMarketIndexPageProps,
} from '../../../types/page-props/TradeMarketIndexPageProps';

const page = usePage<TradeMarketIndexPageProps>();

const selectedTypes = defineModel<TradeListingFilters['types']>('types', {
  default: () => [],
});

const isShiny = defineModel<boolean>('isShiny', { default: false });

const minBoost = defineModel<number | null>('minBoost', { default: null });

const minLevel = defineModel<number | null>('minLevel', { default: null });

defineEmits<{
  apply: [value: void];
  close: [value: void];
}>();

const minBoostChoice = computed({
  get: () => minBoost.value ?? 0,
  set: (value: string | number) => (minBoost.value = Number(value) || null),
});

const minLevelChoice = computed({
  get: () => minLevel.value ?? 0,
  set: (value: string | number) => (minLevel.value = Number(value) || null),
});

const activeFiltersCount = computed(() => {
  const active = page.props.filters.active;

  return (
    active.types.length +
    (active.isShiny ? 1 : 0) +
    (active.minBoost === null ? 0 : 1) +
    (active.minLevel === null ? 0 : 1)
  );
});

function resetFilters() {
  selectedTypes.value = [];
  isShiny.value = false;
  minBoost.value = null;
  minLevel.value = null;
}
</script>
