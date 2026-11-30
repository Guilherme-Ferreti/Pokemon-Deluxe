<template>
  <div class="flex flex-wrap justify-center gap-2">
    <Button
      type="button"
      size="lg"
      data-test="encounter-card__battle-button"
      :disabled="form.processing"
      @click="handleBattle"
    >
      Battle
    </Button>
    <Button
      type="button"
      variant="outline"
      size="lg"
      data-test="encounter-card__keep-exploring-button"
      :disabled="form.processing"
      @click="handleKeepExploring"
    >
      Keep exploring
    </Button>
  </div>
</template>

<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { Button } from '@/shared/components/ui/button';
import { route } from '@/shared/types/helpers/route';
import type { ExploreShowPageProps } from '../../../types/page-props/ExploreShowPageProps';

const page = usePage<ExploreShowPageProps>();

const form = useForm();

function handleBattle() {
  form.post(route('exploration.web.battle'));
}

function handleKeepExploring() {
  form.post(route('exploration.web.explore', { area: page.props.area.slug }));
}
</script>
