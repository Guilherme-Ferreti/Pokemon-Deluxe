<template>
  <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
    <span class="text-muted-foreground">Reward:</span>
    <MoneyAmount
      v-if="reward.money > 0"
      class="font-medium"
      :amount="reward.money"
    />
    <span
      v-for="item in reward.items"
      :key="item.name"
      class="inline-flex items-center gap-1"
    >
      <ItemSprite
        v-if="item.sprite"
        class="size-6"
        :name="item.name"
        :url="item.sprite"
      />
      {{ item.name }}
    </span>
  </div>
</template>

<script setup lang="ts">
import ItemSprite from '@/shared/components/game/ItemSprite.vue';
import MoneyAmount from '@/shared/components/game/MoneyAmount.vue';
import type { Mission } from '../../../types/page-props/MissionsIndexPageProps';

defineProps<{
  reward: Mission['reward'];
}>();
</script>
