<template>
  <template v-if="page.props.listings.data.length > 0">
    <ul
      class="grid grid-cols-[repeat(auto-fill,minmax(13rem,1fr))] gap-4"
      data-test="trade-listing-grid"
    >
      <li
        v-for="listing in page.props.listings.data"
        :key="listing.id"
      >
        <TradeListingCard
          :listing="listing"
          :test-id-block="`trade-listing-${listing.id}-card`"
        />
      </li>
    </ul>
    <AppPagination
      :list="page.props.listings"
      :only="['listings']"
      preserve-scroll
    />
  </template>
  <AppEmptyState
    v-else-if="hasActiveFilters"
    title="No listings match"
    description="Try fewer filters, or check back later: new listings arrive all the time."
    data-test="trade-listing-grid__no-match-empty-state"
    :icon="IconFilterOff"
  >
    <Button
      variant="outline"
      as-child
    >
      <Link
        data-test="trade-listing-grid__clear-filters-link"
        :href="route('trading.web.index')"
      >
        Clear filters
      </Link>
    </Button>
  </AppEmptyState>
  <AppEmptyState
    v-else
    title="No listings yet"
    description="When players list Pokémon for trade, they show up here."
    data-test="trade-listing-grid__empty-state"
    :icon="IconArrowsExchange"
  />
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { IconArrowsExchange, IconFilterOff } from '@tabler/icons-vue';
import { computed } from 'vue';
import AppEmptyState from '@/shared/components/content/AppEmptyState.vue';
import TradeListingCard from '@/shared/components/game/TradeListingCard.vue';
import AppPagination from '@/shared/components/list/AppPagination.vue';
import { Button } from '@/shared/components/ui/button';
import { route } from '@/shared/types/helpers/route';
import type { TradeMarketIndexPageProps } from '../../../types/page-props/TradeMarketIndexPageProps';

const page = usePage<TradeMarketIndexPageProps>();

const hasActiveFilters = computed(() => {
  const active = page.props.filters.active;

  return (
    !!active.search ||
    active.types.length > 0 ||
    active.isShiny ||
    active.minBoost !== null ||
    active.minLevel !== null
  );
});
</script>
