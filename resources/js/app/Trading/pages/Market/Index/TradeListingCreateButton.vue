<template>
  <div>
    <Button
      type="button"
      data-test="trade-listing-create-button"
      @click="isPickerOpen = true"
    >
      <IconPlus />
      New listing
    </Button>
    <TradeListingPickerDialog
      v-model:open="isPickerOpen"
      @pick="openDetails"
    />
    <TradeListingDetailsDialog
      v-if="pickedPokemon"
      v-model:open="isDetailsOpen"
      has-back-step
      test-id-block="trade-listing-details-dialog"
      :pokemon="pickedPokemon"
      :rules="page.props.listingRules"
      @back="backToPicker"
    />
  </div>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { IconPlus } from '@tabler/icons-vue';
import { ref } from 'vue';
import TradeListingDetailsDialog from '@/shared/components/game/TradeListingDetailsDialog.vue';
import { Button } from '@/shared/components/ui/button';
import type {
  ListablePokemon,
  TradeMarketIndexPageProps,
} from '../../../types/page-props/TradeMarketIndexPageProps';
import TradeListingPickerDialog from './TradeListingPickerDialog.vue';

const page = usePage<TradeMarketIndexPageProps>();

const isPickerOpen = ref(false);

const isDetailsOpen = ref(false);

const pickedPokemon = ref<ListablePokemon | null>(null);

const openDetails = (pokemon: ListablePokemon) => {
  pickedPokemon.value = pokemon;
  isPickerOpen.value = false;
  isDetailsOpen.value = true;
};

const backToPicker = () => {
  isDetailsOpen.value = false;
  isPickerOpen.value = true;
};
</script>
