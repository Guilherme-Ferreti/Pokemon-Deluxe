<template>
  <Tooltip>
    <TooltipTrigger as-child>
      <span
        v-bind="$attrs"
        tabindex="-1"
      >
        <Button
          type="button"
          variant="outline"
          :data-test="testId"
          disabled
        >
          <slot />
        </Button>
      </span>
    </TooltipTrigger>
    <TooltipContent>
      On trade hold: cancel its listing or withdraw its offer first
    </TooltipContent>
  </Tooltip>
</template>

<script setup lang="ts">
import { Button } from '@/shared/components/ui/button';
import {
  Tooltip,
  TooltipContent,
  TooltipTrigger,
} from '@/shared/components/ui/tooltip';

defineOptions({ inheritAttrs: false });

defineProps<{
  testId: string;
}>();
</script>
