<template>
  <Avatar class="size-12 rounded-lg">
    <AvatarImage
      v-if="trainer.sprite"
      :src="trainer.sprite"
      :alt="trainer.fullName"
    />
    <AvatarFallback class="rounded-lg">
      <IconUser class="size-5" />
    </AvatarFallback>
  </Avatar>
</template>

<script setup lang="ts">
import { IconUser } from '@tabler/icons-vue';
import {
  Avatar,
  AvatarFallback,
  AvatarImage,
} from '@/shared/components/ui/avatar';
import type { TrainerListItem } from '../../../types/page-props/TrainersIndexPageProps';

defineProps<{
  trainer: TrainerListItem;
}>();
</script>
