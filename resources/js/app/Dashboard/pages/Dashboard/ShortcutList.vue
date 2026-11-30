<template>
  <section
    class="flex flex-col gap-2"
    data-test="shortcut-list"
  >
    <h2 class="text-base font-semibold">Shortcuts</h2>
    <ul class="flex flex-wrap gap-2">
      <li
        v-for="shortcut in shortcuts"
        :key="shortcut.title"
      >
        <Button
          variant="outline"
          as-child
        >
          <Link :href="shortcut.url">
            <component :is="shortcut.icon" />
            {{ shortcut.title }}
          </Link>
        </Button>
      </li>
    </ul>
  </section>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
  IconArchive,
  IconArrowsExchange,
  IconBuildingStore,
  IconPokeball,
  IconTargetArrow,
  IconTrees,
} from '@tabler/icons-vue';
import { Button } from '@/shared/components/ui/button';
import { route } from '@/shared/types/helpers/route';

const shortcuts = [
  { title: 'Explore', url: route('exploration.web.index'), icon: IconTrees },
  { title: 'Party', url: route('pokemon.web.party'), icon: IconPokeball },
  { title: 'Box', url: route('pokemon.web.box.index'), icon: IconArchive },
  { title: 'Shop', url: route('shop.web.index'), icon: IconBuildingStore },
  {
    title: 'Missions',
    url: route('missions.web.index'),
    icon: IconTargetArrow,
  },
  {
    title: 'Trading',
    url: route('trading.web.index'),
    icon: IconArrowsExchange,
  },
];
</script>
