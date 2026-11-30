<template>
  <Head title="Players" />
  <AppPageHeader
    title="Players"
    :description="description"
  >
    <PlayerSearchInput />
  </AppPageHeader>
  <PlayerList />
</template>

<script setup lang="ts">
import { Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppPageHeader from '@/shared/components/layout/AppPageHeader.vue';
import type { PlayersIndexPageProps } from '../../../types/page-props/PlayersIndexPageProps';
import PlayerList from './PlayerList.vue';
import PlayerSearchInput from './PlayerSearchInput.vue';

const page = usePage<PlayersIndexPageProps>();

const description = computed(() => {
  if (page.props.search === null) {
    return 'Find other players by name. Newest players first.';
  }

  const total = page.props.players.total;

  return `${total} ${total === 1 ? 'player' : 'players'} found`;
});

setLayoutProps({
  breadcrumbs: [
    {
      name: 'Players',
    },
  ],
});
</script>
