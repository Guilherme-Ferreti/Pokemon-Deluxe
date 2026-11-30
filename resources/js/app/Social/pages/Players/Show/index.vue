<template>
  <Head :title="page.props.player.name" />
  <PlayerHeaderCard />
  <PlayerStatGrid />
  <PlayerBadgesCard />
  <PlayerListingGrid />
</template>

<script setup lang="ts">
import { Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import { route } from '@/shared/types/helpers/route';
import type { PlayerShowPageProps } from '../../../types/page-props/PlayerShowPageProps';
import PlayerBadgesCard from './PlayerBadgesCard.vue';
import PlayerHeaderCard from './PlayerHeaderCard.vue';
import PlayerListingGrid from './PlayerListingGrid.vue';
import PlayerStatGrid from './PlayerStatGrid.vue';

const page = usePage<PlayerShowPageProps>();

setLayoutProps({
  breadcrumbs: [
    {
      name: 'Players',
      href: route('social.web.players.index'),
    },
    {
      name: page.props.player.name,
    },
  ],
});
</script>
