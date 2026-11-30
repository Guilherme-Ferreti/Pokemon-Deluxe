<template>
  <button
    type="button"
    class="relative flex cursor-pointer flex-col items-center gap-2 rounded-xl border bg-card px-3 pt-5 pb-4 text-center transition-colors hover:border-ring focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none motion-reduce:transition-none"
    :data-test="`inventory-item-${item.id}-tile`"
  >
    <Badge
      v-if="isXpShare"
      variant="secondary"
      class="absolute top-2 right-2"
      :class="
        page.props.isXpShareEnabled &&
        'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300'
      "
      :data-test="`inventory-item-${item.id}-tile__xp-share-indicator`"
    >
      {{ page.props.isXpShareEnabled ? 'On' : 'Off' }}
    </Badge>
    <Badge
      v-else
      variant="secondary"
      class="absolute top-2 right-2 tabular-nums"
    >
      x{{ item.quantity.toLocaleString('en-US') }}
    </Badge>
    <ItemSprite
      class="size-10"
      :name="item.name"
      :url="item.sprite"
    />
    <span class="text-sm font-medium">{{ item.name }}</span>
  </button>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ItemSprite from '@/shared/components/game/ItemSprite.vue';
import { Badge } from '@/shared/components/ui/badge';
import type {
  InventoryIndexPageProps,
  OwnedItem,
} from '../../../types/page-props/InventoryIndexPageProps';

const props = defineProps<{
  item: OwnedItem;
}>();

const page = usePage<InventoryIndexPageProps>();

const isXpShare = computed(() => props.item.slug === 'xp-share');
</script>
