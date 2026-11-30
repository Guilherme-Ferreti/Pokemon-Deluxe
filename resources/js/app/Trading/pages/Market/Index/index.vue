<template>
  <Head title="Trade market" />
  <AppPageHeader
    title="Trade market"
    description="Offer your Pokémon and items for Pokémon other players have listed."
  >
    <div class="flex flex-wrap gap-2">
      <Button
        variant="outline"
        as-child
      >
        <Link
          data-test="trade-market__my-trades-link"
          :href="route('trading.web.mine')"
        >
          My trades
        </Link>
      </Button>
      <TradeListingCreateButton />
    </div>
  </AppPageHeader>
  <AppSection>
    <TradeListingSearchForm />
    <TradeListingGrid />
  </AppSection>
  <RecentTradesCard />
</template>

<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import AppSection from '@/shared/components/content/AppSection.vue';
import AppPageHeader from '@/shared/components/layout/AppPageHeader.vue';
import { Button } from '@/shared/components/ui/button';
import { route } from '@/shared/types/helpers/route';
import RecentTradesCard from './RecentTradesCard.vue';
import TradeListingCreateButton from './TradeListingCreateButton.vue';
import TradeListingGrid from './TradeListingGrid.vue';
import TradeListingSearchForm from './TradeListingSearchForm.vue';

setLayoutProps({
  breadcrumbs: [
    {
      name: 'Trading',
      href: route('trading.web.index'),
    },
    {
      name: 'Market',
    },
  ],
});
</script>
