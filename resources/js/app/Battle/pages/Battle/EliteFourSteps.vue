<template>
  <ol
    class="flex flex-wrap items-center gap-1"
    aria-label="Elite Four progress"
    data-test="elite-four-steps"
  >
    <li
      v-for="(step, index) in steps"
      :key="index"
      class="flex items-center gap-1"
    >
      <IconChevronRight
        v-if="index > 0"
        class="size-4 text-muted-foreground"
        aria-hidden="true"
      />
      <Badge
        :variant="step.isCurrent ? 'outline' : 'secondary'"
        :class="
          cn(
            'rounded-full',
            step.isBeaten && 'text-muted-foreground',
            step.isCurrent && 'border-foreground font-semibold',
          )
        "
        :aria-current="step.isCurrent ? 'step' : undefined"
      >
        {{ step.name ?? '???' }}
        <IconCheck
          v-if="step.isBeaten"
          aria-label="beaten"
        />
      </Badge>
    </li>
  </ol>
</template>

<script setup lang="ts">
import { IconCheck, IconChevronRight } from '@tabler/icons-vue';
import { Badge } from '@/shared/components/ui/badge';
import { cn } from '@/shared/lib/utils';

defineProps<{
  steps: { name: string | null; isBeaten: boolean; isCurrent: boolean }[];
}>();
</script>
