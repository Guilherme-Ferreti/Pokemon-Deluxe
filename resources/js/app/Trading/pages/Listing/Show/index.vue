<template>
  <Head :title="page.props.listing.pokemon.name" />
  <TradeListingHero />
  <TradeOfferList />
</template>

<script setup lang="ts">
import { Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import { route } from '@/shared/types/helpers/route';
import type { TradeListingShowPageProps } from '../../../types/page-props/TradeListingShowPageProps';
import TradeListingHero from './TradeListingHero.vue';
import TradeOfferList from './TradeOfferList.vue';

const page = usePage<TradeListingShowPageProps>();

setLayoutProps({
  breadcrumbs: [
    {
      name: 'Trade market',
      href: route('trading.web.index'),
    },
    {
      name: page.props.listing.pokemon.name,
    },
  ],
});
</script>
