<template>
  <span class="tabular-nums">
    <WhenMounted>
      {{ formattedRemaining }}
      <template #fallback>--:--:--</template>
    </WhenMounted>
  </span>
</template>

<script setup lang="ts">
import { router, usePage, WhenMounted } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import type { MissionsIndexPageProps } from '../../../types/page-props/MissionsIndexPageProps';

const page = usePage<MissionsIndexPageProps>();

const now = ref(0);

let interval: number;

const remainingSeconds = computed(() =>
  Math.max(
    Math.floor((new Date(page.props.resetsAt).getTime() - now.value) / 1000),
    0,
  ),
);

const formattedRemaining = computed(() =>
  [
    Math.floor(remainingSeconds.value / 3600),
    Math.floor((remainingSeconds.value % 3600) / 60),
    remainingSeconds.value % 60,
  ]
    .map((part) => String(part).padStart(2, '0'))
    .join(':'),
);

const tick = () => {
  now.value = Date.now();

  if (remainingSeconds.value === 0) {
    clearInterval(interval);

    router.reload();
  }
};

onMounted(() => {
  now.value = Date.now();

  interval = setInterval(tick, 1000);
});

onUnmounted(() => clearInterval(interval));
</script>
