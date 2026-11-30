<template>
  <form
    class="w-full sm:w-64"
    role="search"
    data-test="player-search-input"
    @submit.prevent="submitSearch"
  >
    <AppInput
      v-model="search"
      type="search"
      name="search"
      placeholder="Search by name"
      aria-label="Search players by name"
      autocomplete="off"
      :icon="IconSearch"
    />
  </form>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { IconSearch } from '@tabler/icons-vue';
import { computed } from 'vue';
import AppInput from '@/shared/components/form/AppInput.vue';
import { useSearchForm } from '@/shared/composables/useSearchForm';
import { route } from '@/shared/types/helpers/route';
import type { PlayersIndexPageProps } from '../../../types/page-props/PlayersIndexPageProps';

const page = usePage<PlayersIndexPageProps>();

const { searchForm, submitSearch } = useSearchForm(
  { search: page.props.search },
  route('social.web.players.index'),
  ['players', 'search'],
);

const search = computed({
  get: () => searchForm.search ?? '',
  set: (value: string) => (searchForm.search = value),
});
</script>
