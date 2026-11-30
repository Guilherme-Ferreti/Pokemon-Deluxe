<template>
  <AlertDialog v-model:open="isOpen">
    <AlertDialogTrigger as-child>
      <Button
        type="button"
        variant="outline"
        class="border-destructive/50 text-destructive hover:bg-destructive/10 hover:text-destructive"
        data-test="trade-listing-cancel-dialog__open-button"
      >
        Cancel listing
      </Button>
    </AlertDialogTrigger>
    <AlertDialogContent data-test="trade-listing-cancel-dialog">
      <AlertDialogHeader>
        <AlertDialogTitle>Cancel this listing?</AlertDialogTitle>
        <AlertDialogDescription>
          The {{ formatMoney(page.props.listing.fee) }} fee isn't refunded.
          <template v-if="page.props.pendingOfferCount > 0">
            The {{ offersText }} will be declined and returned, and
          </template>
          {{ page.props.listing.pokemon.name }} goes back to your Box.
        </AlertDialogDescription>
      </AlertDialogHeader>
      <AlertDialogFooter>
        <AlertDialogCancel>Keep listing</AlertDialogCancel>
        <AlertDialogAction
          data-test="trade-listing-cancel-dialog__cancel-button"
          :class="buttonVariants({ variant: 'destructive' })"
          :disabled="isRequestRunning"
          @click.prevent="cancelListing"
        >
          Cancel listing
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
import { Button, buttonVariants } from '@/shared/components/ui/button';
import { useIsRequestRunning } from '@/shared/composables/useIsRequestRunning';
import { formatMoney } from '@/shared/lib/utils';
import { route } from '@/shared/types/helpers/route';
import type { TradeListingShowPageProps } from '../../../types/page-props/TradeListingShowPageProps';

const page = usePage<TradeListingShowPageProps>();

const isOpen = ref(false);

const isRequestRunning = useIsRequestRunning();

const offersText = computed(() =>
  page.props.pendingOfferCount === 1
    ? 'offer'
    : `${page.props.pendingOfferCount} offers`,
);

const cancelListing = () => {
  router.delete(
    route('trading.web.listings.destroy', { listing: page.props.listing.id }),
    {
      preserveScroll: true,
      onSuccess: () => (isOpen.value = false),
    },
  );
};
</script>
