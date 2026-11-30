<template>
  <section
    class="flex flex-col gap-2"
    data-test="player-listing-grid"
  >
    <h2 class="text-base font-semibold">Active trade listings</h2>
    <ul
      v-if="page.props.player.listings.length > 0"
      class="grid grid-cols-[repeat(auto-fill,minmax(13rem,1fr))] gap-4"
    >
      <li
        v-for="listing in page.props.player.listings"
        :key="listing.id"
      >
        <TradeListingCard
          :listing="listing"
          :is-seller-shown="false"
          :test-id-block="`player-listing-grid__listing-${listing.id}-card`"
        />
      </li>
    </ul>
    <Card
      v-else
      class="p-4"
    >
      <p
        class="text-sm text-muted-foreground"
        data-test="player-listing-grid__empty-state"
      >
        No active listings.
      </p>
    </Card>
  </section>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import TradeListingCard from '@/shared/components/game/TradeListingCard.vue';
import { Card } from '@/shared/components/ui/card';
import type { PlayerShowPageProps } from '../../../types/page-props/PlayerShowPageProps';

const page = usePage<PlayerShowPageProps>();
</script>
