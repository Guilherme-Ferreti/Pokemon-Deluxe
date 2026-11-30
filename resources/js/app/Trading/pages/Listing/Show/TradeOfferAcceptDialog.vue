<template>
  <AlertDialog v-model:open="isOpen">
    <AlertDialogTrigger as-child>
      <Button
        type="button"
        :data-test="`trade-offer-${offer.id}-card__accept-button`"
      >
        Accept
      </Button>
    </AlertDialogTrigger>
    <AlertDialogContent data-test="trade-offer-accept-dialog">
      <AlertDialogHeader>
        <AlertDialogTitle>
          Trade {{ page.props.listing.pokemon.name }} to
          {{ offer.offererName }}?
        </AlertDialogTitle>
        <AlertDialogDescription class="flex flex-col gap-2">
          <span class="text-foreground">
            You get <strong>{{ receivedText }}</strong
            >.
          </span>
          <span>
            <template v-if="otherOfferCount > 0">
              The other
              {{
                otherOfferCount === 1 ? 'offer' : `${otherOfferCount} offers`
              }}
              will be declined and returned.
            </template>
            This can't be undone.
          </span>
        </AlertDialogDescription>
      </AlertDialogHeader>
      <AlertDialogFooter>
        <AlertDialogCancel>Not now</AlertDialogCancel>
        <AlertDialogAction
          data-test="trade-offer-accept-dialog__trade-button"
          :disabled="isRequestRunning"
          @click.prevent="acceptOffer"
        >
          Trade
        </AlertDialogAction>
      </AlertDialogFooter>
    </AlertDialogContent>
  </AlertDialog>
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
  AlertDialogTrigger,
} from '@/shared/components/ui/alert-dialog';
import { Button } from '@/shared/components/ui/button';
import { useIsRequestRunning } from '@/shared/composables/useIsRequestRunning';
import { route } from '@/shared/types/helpers/route';
import type {
  TradeListingShowPageProps,
  TradeOffer,
} from '../../../types/page-props/TradeListingShowPageProps';

const props = defineProps<{
  offer: TradeOffer;
}>();

const page = usePage<TradeListingShowPageProps>();

const isOpen = ref(false);

const isRequestRunning = useIsRequestRunning();

const otherOfferCount = computed(() => page.props.pendingOfferCount - 1);

const receivedText = computed(() =>
  [
    ...props.offer.pokemon.map(
      (pokemon) => `${pokemon.name} (Lv ${pokemon.level}, +${pokemon.boost})`,
    ),
    ...props.offer.items.map((item) => `${item.quantity} × ${item.name}`),
  ].join(', '),
);

const acceptOffer = () => {
  router.post(
    route('trading.web.offers.accept', { offer: props.offer.id }),
    {},
    {
      preserveScroll: true,
      onSuccess: () => (isOpen.value = false),
    },
  );
};
</script>
