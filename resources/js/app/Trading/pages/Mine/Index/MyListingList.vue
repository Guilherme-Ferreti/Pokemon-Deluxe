<template>
  <Card
    v-if="page.props.listings.length > 0"
    class="gap-0 py-0"
  >
    <ul
      class="flex flex-col divide-y"
      data-test="my-listing-list"
    >
      <li
        v-for="listing in page.props.listings"
        :key="listing.id"
      >
        <Link
          class="flex flex-wrap items-center gap-3 px-4 py-3 transition-colors hover:bg-muted"
          :href="route('trading.web.listings.show', { listing: listing.id })"
          :data-test="`my-listing-list__listing-${listing.id}-link`"
        >
          <SpeciesPortrait
            class="size-10 shrink-0"
            :url="listing.pokemon.portrait"
            :name="listing.pokemon.name"
          />
          <span class="flex min-w-0 flex-1 flex-col">
            <strong class="text-sm">{{ listing.pokemon.name }}</strong>
            <span class="text-xs text-muted-foreground tabular-nums">
              Lv {{ listing.pokemon.level }} · +{{ listing.pokemon.boost }} ·
              {{
                listing.timeLeft
                  ? `expires in ${listing.timeLeft}`
                  : 'expiring now'
              }}
            </span>
          </span>
          <Badge
            variant="outline"
            class="tabular-nums"
            :class="
              listing.offerCount > 0 &&
              'border-yellow-300 bg-yellow-100 text-yellow-800 dark:border-yellow-700 dark:bg-yellow-950 dark:text-yellow-300'
            "
            :data-test="`my-listing-list__listing-${listing.id}-offer-count`"
          >
            {{ offerCountText(listing.offerCount) }}
          </Badge>
          <TradeStatusBadge :status="ListingStatus.OPEN" />
        </Link>
      </li>
    </ul>
  </Card>
  <AppEmptyState
    v-else
    title="No listings yet"
    description="List a Pokémon on the trade market and other players can make offers for it."
    data-test="my-listing-list__empty-state"
    :icon="IconArrowsExchange"
  >
    <Button as-child>
      <Link :href="route('trading.web.index')">Go to the trade market</Link>
    </Button>
  </AppEmptyState>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { IconArrowsExchange } from '@tabler/icons-vue';
import AppEmptyState from '@/shared/components/content/AppEmptyState.vue';
import SpeciesPortrait from '@/shared/components/game/SpeciesPortrait.vue';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { Card } from '@/shared/components/ui/card';
import { ListingStatus } from '@/shared/types/enums';
import { route } from '@/shared/types/helpers/route';
import type { MyTradesIndexPageProps } from '../../../types/page-props/MyTradesIndexPageProps';
import TradeStatusBadge from './TradeStatusBadge.vue';

const page = usePage<MyTradesIndexPageProps>();

const offerCountText = (count: number) => {
  if (count === 0) {
    return 'No offers yet';
  }

  return count === 1 ? '1 offer' : `${count} offers`;
};
</script>
