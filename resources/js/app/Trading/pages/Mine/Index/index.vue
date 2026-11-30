<template>
  <Head title="My trades" />
  <AppPageHeader
    title="My trades"
    description="Your listings, the offers you've made, and everything that's finished."
  />
  <Tabs
    v-model="selectedTab"
    class="gap-4"
    data-test="my-trades-tabs"
  >
    <TabsList>
      <TabsTrigger
        value="listings"
        data-test="my-trades-tabs__listings-button"
      >
        My listings
        <Badge
          variant="secondary"
          class="tabular-nums"
        >
          {{ page.props.listings.length }}
        </Badge>
      </TabsTrigger>
      <TabsTrigger
        value="offers"
        data-test="my-trades-tabs__offers-button"
      >
        My offers
        <Badge
          variant="secondary"
          class="tabular-nums"
        >
          {{ page.props.offers.length }}
        </Badge>
      </TabsTrigger>
      <TabsTrigger
        value="history"
        data-test="my-trades-tabs__history-button"
      >
        History
      </TabsTrigger>
    </TabsList>
    <TabsContent value="listings">
      <MyListingList />
    </TabsContent>
    <TabsContent value="offers">
      <MyOfferList />
    </TabsContent>
    <TabsContent value="history">
      <TradeHistoryList />
    </TabsContent>
  </Tabs>
</template>

<script setup lang="ts">
import { Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import AppPageHeader from '@/shared/components/layout/AppPageHeader.vue';
import { Badge } from '@/shared/components/ui/badge';
import {
  Tabs,
  TabsContent,
  TabsList,
  TabsTrigger,
} from '@/shared/components/ui/tabs';
import { useTabInUrl } from '@/shared/composables/useTabInUrl';
import { route } from '@/shared/types/helpers/route';
import type { MyTradesIndexPageProps } from '../../../types/page-props/MyTradesIndexPageProps';
import MyListingList from './MyListingList.vue';
import MyOfferList from './MyOfferList.vue';
import TradeHistoryList from './TradeHistoryList.vue';

const page = usePage<MyTradesIndexPageProps>();

const selectedTab = useTabInUrl(['listings', 'offers', 'history'], 'listings');

setLayoutProps({
  breadcrumbs: [
    {
      name: 'Trade market',
      href: route('trading.web.index'),
    },
    {
      name: 'My trades',
    },
  ],
});
</script>
