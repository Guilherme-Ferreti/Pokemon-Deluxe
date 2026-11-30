<template>
  <Link
    :href="url"
    :aria-current="isCurrentPage(url) ? 'page' : undefined"
    :class="{ relative: dotLabel }"
  >
    <component
      :is="icon"
      v-if="icon"
    />
    <span>{{ title }}</span>
    <template v-if="dotLabel">
      <span
        class="absolute top-1 right-1 hidden size-2 rounded-full bg-primary group-data-[collapsible=icon]:block"
        aria-hidden="true"
      />
      <Tooltip>
        <TooltipTrigger as-child>
          <span
            class="ml-auto size-2 shrink-0 rounded-full bg-primary group-data-[collapsible=icon]:hidden"
            :data-test="`app-nav-link__${dotLabel.testId}-indicator`"
          />
        </TooltipTrigger>
        <TooltipContent side="right">{{ dotLabel.text }}</TooltipContent>
      </Tooltip>
      <span class="sr-only">({{ dotLabel.text }})</span>
    </template>
  </Link>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { Icon } from '@tabler/icons-vue';
import {
  Tooltip,
  TooltipContent,
  TooltipTrigger,
} from '@/shared/components/ui/tooltip';
import { isCurrentPage } from '@/shared/lib/utils';

defineProps<{
  title: string;
  url: string;
  icon?: Icon;
  dotLabel?: {
    text: string;
    testId: string;
  };
}>();
</script>
