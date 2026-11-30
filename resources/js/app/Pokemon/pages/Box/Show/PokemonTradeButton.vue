<template>
  <Button
    v-if="listing.openListingId"
    variant="outline"
    as-child
  >
    <Link
      data-test="pokemon-trade-button__view-listing-link"
      :href="
        route('trading.web.listings.show', { listing: listing.openListingId })
      "
    >
      <IconArrowsExchange />
      View listing
    </Link>
  </Button>
  <Tooltip v-else-if="listing.unlistableReason">
    <TooltipTrigger as-child>
      <span tabindex="-1">
        <Button
          type="button"
          variant="outline"
          data-test="pokemon-trade-button"
          disabled
        >
          <IconArrowsExchange />
          Trade
        </Button>
      </span>
    </TooltipTrigger>
    <TooltipContent>{{ listing.unlistableReason }}</TooltipContent>
  </Tooltip>
  <template v-else>
    <Button
      type="button"
      variant="outline"
      data-test="pokemon-trade-button"
      @click="isOpen = true"
    >
      <IconArrowsExchange />
      Trade
    </Button>
    <TradeListingDetailsDialog
      v-model:open="isOpen"
      test-id-block="pokemon-trade-listing-details-dialog"
      :pokemon="pokemonToList"
      :rules="listing.rules"
    />
  </template>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { IconArrowsExchange } from '@tabler/icons-vue';
import { computed, ref } from 'vue';
import TradeListingDetailsDialog from '@/shared/components/game/TradeListingDetailsDialog.vue';
import { Button } from '@/shared/components/ui/button';
import {
  Tooltip,
  TooltipContent,
  TooltipTrigger,
} from '@/shared/components/ui/tooltip';
import type { PokemonType } from '@/shared/types/enums';
import { route } from '@/shared/types/helpers/route';
import type { PokemonToList } from '@/shared/types/response';
import type { BoxShowPageProps } from '../../../types/page-props/BoxShowPageProps';

const page = usePage<BoxShowPageProps>();

const isOpen = ref(false);

const listing = computed(() => page.props.listing);

const pokemonToList = computed<PokemonToList>(() => ({
  id: page.props.pokemon.id,
  name: page.props.pokemon.name,
  gender: page.props.pokemon.gender,
  portrait: page.props.pokemon.portrait,
  isShiny: page.props.pokemon.isShiny,
  level: page.props.pokemon.level,
  boost: page.props.pokemon.boost,
  types: page.props.pokemon.species.types.filter(
    (type): type is PokemonType => type !== undefined,
  ),
}));
</script>
