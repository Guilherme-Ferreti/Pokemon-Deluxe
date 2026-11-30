<template>
  <section
    v-if="page.props.offers.length > 0 || page.props.listing.isSeller"
    class="flex flex-col gap-3"
    data-test="trade-offer-list"
  >
    <h2 class="text-base font-semibold">
      {{ title }}
    </h2>
    <ul
      v-if="page.props.offers.length > 0"
      class="flex flex-col gap-3"
    >
      <li
        v-for="offer in page.props.offers"
        :key="offer.id"
      >
        <TradeOfferCard :offer="offer" />
      </li>
    </ul>
    <p
      v-else
      class="text-sm text-muted-foreground"
      data-test="trade-offer-list__empty-state"
    >
      No offers yet. Players can make one while the listing is open.
    </p>
  </section>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { TradeListingShowPageProps } from '../../../types/page-props/TradeListingShowPageProps';
import TradeOfferCard from './TradeOfferCard.vue';

const page = usePage<TradeListingShowPageProps>();

const title = computed(() => {
  if (page.props.listing.isSeller) {
    return `Offers · ${page.props.offers.length}`;
  }

  return page.props.offers.some((offer) => offer.isOwn)
    ? 'Your offer'
    : 'Accepted offer';
});
</script>
