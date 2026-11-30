<template>
  <Head title="Trainers" />
  <AppPageHeader
    title="Trainers"
    description="Battle trainers to earn money. Stronger trainers pay more."
  >
    <InputGroup class="w-full bg-background shadow-xs sm:w-64">
      <InputGroupInput
        v-model="search"
        type="search"
        placeholder="Search by name"
        autocomplete="off"
        aria-label="Search by name"
        data-test="trainers-page__search-input"
      />
      <InputGroupAddon>
        <IconSearch />
      </InputGroupAddon>
    </InputGroup>
  </AppPageHeader>
  <TrainersTabs :search="search" />
</template>

<script setup lang="ts">
import { Head, setLayoutProps } from '@inertiajs/vue3';
import { IconSearch } from '@tabler/icons-vue';
import { ref } from 'vue';
import AppPageHeader from '@/shared/components/layout/AppPageHeader.vue';
import {
  InputGroup,
  InputGroupAddon,
  InputGroupInput,
} from '@/shared/components/ui/input-group';
import { route } from '@/shared/types/helpers/route';
import TrainersTabs from './TrainersTabs.vue';

setLayoutProps({
  breadcrumbs: [
    {
      name: 'Trainers',
      href: route('trainers.web.index'),
    },
    {
      name: 'List',
    },
  ],
});

const search = ref('');
</script>
