<template>
  <Head title="Trade market" />
  <AppPageHeader
    title="Trade market"
    description="Offer your Pokémon and items for Pokémon other players have listed."
  >
    <TradeListingCreateButton />
  </AppPageHeader>
  <AppSection>
    <TradeListingSearchForm />
    <TradeListingGrid />
  </AppSection>
  <RecentTradesCard />
</template>

<script setup lang="ts">
import { Head, setLayoutProps } from '@inertiajs/vue3';
import AppSection from '@/shared/components/content/AppSection.vue';
import AppPageHeader from '@/shared/components/layout/AppPageHeader.vue';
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
