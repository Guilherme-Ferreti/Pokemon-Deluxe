<template>
  <span
    :class="
      cn(
        'flex size-14 shrink-0 items-center justify-center rounded-xl border-2',
        isEarned
          ? 'border-amber-400 bg-amber-50 text-amber-600 dark:border-amber-500 dark:bg-amber-950 dark:text-amber-400'
          : 'border-dashed border-muted-foreground/40 text-muted-foreground',
        props.class,
      )
    "
  >
    <IconAward
      class="size-7"
      :aria-label="isEarned ? 'Badge earned' : 'Badge not earned yet'"
    />
  </span>
</template>

<script setup lang="ts">
import { IconAward } from '@tabler/icons-vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '@/shared/lib/utils';

const props = defineProps<{
  isEarned: boolean;
  class?: HTMLAttributes['class'];
}>();
</script>
