<template>
  <li
    :class="
      cn(
        'flex min-h-16 items-center gap-2 rounded-lg border bg-card p-2 transition-colors duration-200 motion-reduce:transition-none',
        isLead && 'border-primary/60',
        isDragOver && 'border-primary ring-1 ring-primary',
        isDragged && 'opacity-50',
        isFainted && 'bg-muted/50',
      )
    "
    :draggable="canReorder"
    :data-test="`${testId}`"
    @dragstart="startDragging"
    @dragend="stopDragging"
    @dragover.prevent="canReorder && (isDragOver = true)"
    @dragleave="isDragOver = false"
    @drop.prevent="dropOnSlot"
  >
    <IconGripVertical
      v-if="canReorder"
      class="hidden size-4 shrink-0 cursor-grab text-muted-foreground sm:block"
      aria-hidden="true"
    />
    <Badge
      variant="secondary"
      class="shrink-0 tabular-nums"
      :aria-label="`Position ${position}`"
    >
      {{ position }}
    </Badge>
    <SpeciesPortrait
      :class="
        cn(
          'size-10 shrink-0 rounded-md',
          isShiny && 'ring-2 ring-amber-300 dark:ring-amber-600',
          isFainted && 'grayscale',
        )
      "
      :url="portrait"
      :name="name"
    />
    <div class="flex min-w-0 flex-1 flex-col gap-1">
      <slot />
    </div>
    <span
      v-if="canReorder"
      class="flex shrink-0 gap-1"
    >
      <Button
        type="button"
        variant="ghost"
        size="icon-sm"
        class="size-10"
        :aria-label="`Move ${name} earlier`"
        :data-test="`${testId}__move-earlier-button`"
        :disabled="position === 1"
        @click="emit('move-earlier')"
      >
        <IconArrowUp />
      </Button>
      <Button
        type="button"
        variant="ghost"
        size="icon-sm"
        class="size-10"
        :aria-label="`Move ${name} later`"
        :data-test="`${testId}__move-later-button`"
        :disabled="isLast"
        @click="emit('move-later')"
      >
        <IconArrowDown />
      </Button>
    </span>
  </li>
</template>

<script setup lang="ts">
import {
  IconArrowDown,
  IconArrowUp,
  IconGripVertical,
} from '@tabler/icons-vue';
import { ref } from 'vue';
import SpeciesPortrait from '@/shared/components/game/SpeciesPortrait.vue';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { cn } from '@/shared/lib/utils';

const props = withDefaults(
  defineProps<{
    testId: string;
    name: string;
    portrait: string | null;
    isShiny: boolean;
    position: number;
    isLast: boolean;
    isLead: boolean;
    canReorder: boolean;
    isFainted?: boolean;
  }>(),
  { isFainted: false },
);

const emit = defineEmits<{
  'move-earlier': [];
  'move-later': [];
  'drag-start': [];
  'drag-end': [];
  drop: [];
}>();

const isDragOver = ref(false);

const isDragged = ref(false);

const startDragging = (event: DragEvent) => {
  if (!props.canReorder) {
    event.preventDefault();

    return;
  }

  event.dataTransfer?.setData('text/plain', props.name);

  isDragged.value = true;

  emit('drag-start');
};

const stopDragging = () => {
  isDragged.value = false;

  emit('drag-end');
};

const dropOnSlot = () => {
  isDragOver.value = false;

  emit('drop');
};
</script>
