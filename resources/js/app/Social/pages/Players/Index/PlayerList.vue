<template>
  <AppSection data-test="player-list">
    <Card
      v-if="page.props.players.data.length > 0"
      class="gap-0 py-0"
    >
      <ul class="divide-y">
        <li
          v-for="player in page.props.players.data"
          :key="player.id"
        >
          <Link
            class="flex items-center gap-3 px-4 py-3 transition-colors hover:bg-muted/50"
            :href="route('social.web.players.show', { user: player.id })"
            :data-test="`player-list__player-${player.id}-link`"
          >
            <Avatar class="size-9 rounded-lg">
              <AvatarFallback class="rounded-lg text-sm font-semibold">
                {{ nameInitials(player.name) }}
              </AvatarFallback>
            </Avatar>
            <span class="flex min-w-0 flex-1 flex-col">
              <span class="truncate font-semibold text-foreground">
                {{ player.name }}
              </span>
              <span class="text-xs text-muted-foreground">
                {{
                  player.isJoinedToday
                    ? 'Joined today'
                    : `Joined ${player.joinedOn}`
                }}
              </span>
            </span>
            <span class="text-sm text-muted-foreground tabular-nums">
              Pokédex {{ player.pokedexPercentage }}%
            </span>
          </Link>
        </li>
      </ul>
    </Card>
    <Card v-else>
      <AppEmptyState
        data-test="player-list__empty-state"
        description="Check the spelling, or search for part of the name."
        :icon="IconUserSearch"
        :title="`No players named &quot;${page.props.search ?? ''}&quot;`"
      />
    </Card>
    <AppPagination
      v-if="page.props.players.total > 0"
      :list="page.props.players"
      :only="['players']"
    />
  </AppSection>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { IconUserSearch } from '@tabler/icons-vue';
import AppEmptyState from '@/shared/components/content/AppEmptyState.vue';
import AppSection from '@/shared/components/content/AppSection.vue';
import AppPagination from '@/shared/components/list/AppPagination.vue';
import { Avatar, AvatarFallback } from '@/shared/components/ui/avatar';
import { Card } from '@/shared/components/ui/card';
import { nameInitials } from '@/shared/lib/utils';
import { route } from '@/shared/types/helpers/route';
import type { PlayersIndexPageProps } from '../../../types/page-props/PlayersIndexPageProps';

const page = usePage<PlayersIndexPageProps>();
</script>
