<template>
  <Link
    class="font-semibold text-foreground hover:underline"
    :href="route('social.web.players.show', { user: id })"
  >
    {{ name }}
  </Link>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { route } from '@/shared/types/helpers/route';

defineProps<{
  id: string;
  name: string;
}>();
</script>
