<template>
  <Card
    v-if="page.props.offers.length > 0"
    class="gap-0 py-0"
  >
    <ul
      class="flex flex-col divide-y"
      data-test="my-offer-list"
    >
      <li
        v-for="offer in page.props.offers"
        :key="offer.id"
      >
        <Link
          class="flex flex-wrap items-center gap-3 px-4 py-3 transition-colors hover:bg-muted"
          :href="
            route('trading.web.listings.show', { listing: offer.listingId })
          "
          :data-test="`my-offer-list__offer-${offer.id}-link`"
        >
          <SpeciesPortrait
            class="size-10 shrink-0"
            :url="offer.pokemon.portrait"
            :name="offer.pokemon.name"
          />
          <span class="flex min-w-0 flex-1 flex-col">
            <strong class="text-sm">For {{ offer.pokemon.name }}</strong>
            <span class="text-xs text-muted-foreground">
              by {{ offer.sellerName }} · you offered {{ offer.offered }}
            </span>
          </span>
          <TradeStatusBadge :status="OfferStatus.PENDING" />
        </Link>
      </li>
    </ul>
  </Card>
  <AppEmptyState
    v-else
    title="No offers yet"
    description="Find a Pokémon on the trade market and make an offer for it."
    data-test="my-offer-list__empty-state"
    :icon="IconArrowsExchange"
  >
    <Button
      variant="outline"
      as-child
    >
      <Link :href="route('trading.web.index')">Go to the trade market</Link>
    </Button>
  </AppEmptyState>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { IconArrowsExchange } from '@tabler/icons-vue';
import AppEmptyState from '@/shared/components/content/AppEmptyState.vue';
import SpeciesPortrait from '@/shared/components/game/SpeciesPortrait.vue';
import { Button } from '@/shared/components/ui/button';
import { Card } from '@/shared/components/ui/card';
import { OfferStatus } from '@/shared/types/enums';
import { route } from '@/shared/types/helpers/route';
import type { MyTradesIndexPageProps } from '../../../types/page-props/MyTradesIndexPageProps';
import TradeStatusBadge from './TradeStatusBadge.vue';

const page = usePage<MyTradesIndexPageProps>();
</script>
