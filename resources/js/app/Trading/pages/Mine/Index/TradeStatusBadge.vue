<template>
  <Badge
    variant="outline"
    :class="toneClasses[tone]"
  >
    {{ label }}
  </Badge>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/shared/components/ui/badge';
import { ListingStatus, OfferStatus } from '@/shared/types/enums';

const props = defineProps<{
  status: ListingStatus | OfferStatus;
}>();

type Tone = 'neutral' | 'pending' | 'good' | 'bad';

const toneClasses: Record<Tone, string> = {
  neutral: 'text-muted-foreground',
  pending:
    'border-yellow-300 bg-yellow-100 text-yellow-800 dark:border-yellow-700 dark:bg-yellow-950 dark:text-yellow-300',
  good: 'border-green-300 bg-green-100 text-green-800 dark:border-green-700 dark:bg-green-950 dark:text-green-300',
  bad: 'border-destructive/40 bg-destructive/10 text-destructive',
};

const statusTones: Record<ListingStatus | OfferStatus, Tone> = {
  [ListingStatus.OPEN]: 'neutral',
  [ListingStatus.TRADED]: 'good',
  [ListingStatus.CANCELLED]: 'neutral',
  [ListingStatus.EXPIRED]: 'neutral',
  [OfferStatus.PENDING]: 'pending',
  [OfferStatus.ACCEPTED]: 'good',
  [OfferStatus.DECLINED]: 'bad',
  [OfferStatus.WITHDRAWN]: 'neutral',
};

const tone = computed(() => statusTones[props.status]);

const label = computed(
  () => props.status.charAt(0).toUpperCase() + props.status.slice(1),
);
</script>
