<template>
  <Card data-test="waiting-for-you-card">
    <CardHeader>
      <CardTitle>Waiting for you</CardTitle>
    </CardHeader>
    <CardContent>
      <ul
        v-if="page.props.waitingItems.length > 0"
        class="flex flex-col divide-y"
      >
        <li
          v-for="(item, index) in page.props.waitingItems"
          :key="index"
          class="flex items-center gap-3 py-2"
          :data-test="`waiting-for-you-card__${item.kind}-item`"
        >
          <span
            class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground"
            aria-hidden="true"
          >
            <component
              :is="icons[item.kind]"
              class="size-4"
            />
          </span>
          <span class="flex-1 text-sm">{{ item.text }}</span>
          <Button
            variant="outline"
            size="sm"
            as-child
          >
            <Link :href="item.url">{{ item.linkLabel }}</Link>
          </Button>
        </li>
      </ul>
      <p
        v-else
        class="flex items-center gap-3 text-sm text-muted-foreground"
        data-test="waiting-for-you-card__empty-state"
      >
        <span
          class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-green-100 text-green-700 dark:bg-green-950 dark:text-green-300"
          aria-hidden="true"
        >
          <IconCheck class="size-4" />
        </span>
        All caught up. Nothing needs you right now.
      </p>
    </CardContent>
  </Card>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import type { Icon } from '@tabler/icons-vue';
import {
  IconArrowsExchange,
  IconBuildingCastle,
  IconCheck,
  IconEgg,
  IconGift,
  IconSwords,
  IconTargetArrow,
  IconTrees,
} from '@tabler/icons-vue';
import { Button } from '@/shared/components/ui/button';
import {
  Card,
  CardContent,
  CardHeader,
  CardTitle,
} from '@/shared/components/ui/card';
import { WaitingItemKind } from '../../types/enums/WaitingItemKind';
import type { DashboardPageProps } from '../../types/page-props/DashboardPageProps';

const page = usePage<DashboardPageProps>();

const icons: Record<WaitingItemKind, Icon> = {
  [WaitingItemKind.BATTLE]: IconSwords,
  [WaitingItemKind.EGGS]: IconEgg,
  [WaitingItemKind.REWARDS]: IconGift,
  [WaitingItemKind.OFFERS]: IconArrowsExchange,
  [WaitingItemKind.TOWER_RUN]: IconBuildingCastle,
  [WaitingItemKind.EXPLORE]: IconTrees,
  [WaitingItemKind.DAILY_MISSIONS]: IconTargetArrow,
};
</script>
