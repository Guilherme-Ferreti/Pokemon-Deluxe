<template>
  <div
    class="flex flex-col gap-2.5"
    aria-busy="true"
  >
    <Skeleton
      v-for="row in rows"
      :key="row"
      class="h-7 w-full"
    />
  </div>
</template>

<script setup lang="ts">
import { Skeleton } from '@/shared/components/ui/skeleton';

defineProps<{
  rows: number;
}>();
</script>
