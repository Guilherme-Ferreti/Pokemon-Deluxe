<template>
  <Card
    class="gap-3 p-4"
    :data-test="`trade-offer-${offer.id}-card`"
  >
    <div class="flex flex-wrap items-center justify-between gap-2">
      <span class="text-sm">
        <PlayerNameLink
          :id="offer.offererId"
          :name="offer.offererName"
        />
        <span class="text-muted-foreground"> · {{ offer.madeAgo }}</span>
      </span>
      <div class="flex flex-wrap items-center gap-2">
        <Badge
          v-if="offer.status === OfferStatus.ACCEPTED"
          :data-test="`trade-offer-${offer.id}-card__status`"
        >
          Accepted
        </Badge>
        <template v-else-if="isSellerOfOpenListing">
          <Button
            type="button"
            variant="ghost"
            :disabled="isRequestRunning"
            :data-test="`trade-offer-${offer.id}-card__decline-button`"
            @click="declineOffer"
          >
            Decline
          </Button>
          <TradeOfferAcceptDialog :offer="offer" />
        </template>
        <template v-else-if="offer.isOwn">
          <Badge
            variant="outline"
            :data-test="`trade-offer-${offer.id}-card__status`"
          >
            Pending
          </Badge>
          <Button
            type="button"
            variant="ghost"
            :disabled="isRequestRunning"
            :data-test="`trade-offer-${offer.id}-card__withdraw-button`"
            @click="withdrawOffer"
          >
            Withdraw
          </Button>
        </template>
      </div>
    </div>
    <ul class="flex flex-wrap gap-2">
      <li
        v-for="pokemon in offer.pokemon"
        :key="pokemon.id"
        class="flex items-center gap-2 rounded-lg border p-2"
      >
        <SpeciesSprite
          class="size-10"
          :url="pokemon.frontSprite"
          :name="pokemon.name"
        />
        <span class="flex flex-col">
          <PokemonDisplayName
            class="text-sm font-semibold"
            :name="pokemon.name"
            :gender="pokemon.gender"
          />
          <span class="text-xs text-muted-foreground tabular-nums">
            Lv {{ pokemon.level }} · +{{ pokemon.boost }}
          </span>
        </span>
        <PokemonDetailsDialog :pokemon="pokemon">
          <Button
            type="button"
            variant="ghost"
            size="sm"
            :data-test="`trade-offer-${offer.id}-card__pokemon-${pokemon.id}-details-button`"
          >
            Details
          </Button>
        </PokemonDetailsDialog>
      </li>
      <li
        v-for="item in offer.items"
        :key="item.name"
        class="flex items-center gap-2 rounded-lg border p-2 text-sm"
        :data-test="`trade-offer-${offer.id}-card__item`"
      >
        <ItemSprite
          class="size-8"
          :url="item.sprite"
          :name="item.name"
        />
        <span>
          <strong class="tabular-nums">x{{ item.quantity }}</strong>
          {{ item.name }}
        </span>
      </li>
    </ul>
  </Card>
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ItemSprite from '@/shared/components/game/ItemSprite.vue';
import PlayerNameLink from '@/shared/components/game/PlayerNameLink.vue';
import PokemonDetailsDialog from '@/shared/components/game/PokemonDetailsDialog.vue';
import PokemonDisplayName from '@/shared/components/game/PokemonDisplayName.vue';
import SpeciesSprite from '@/shared/components/game/SpeciesSprite.vue';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { Card } from '@/shared/components/ui/card';
import { useIsRequestRunning } from '@/shared/composables/useIsRequestRunning';
import { ListingStatus, OfferStatus } from '@/shared/types/enums';
import { route } from '@/shared/types/helpers/route';
import type {
  TradeListingShowPageProps,
  TradeOffer,
} from '../../../types/page-props/TradeListingShowPageProps';
import TradeOfferAcceptDialog from './TradeOfferAcceptDialog.vue';

const props = defineProps<{
  offer: TradeOffer;
}>();

const page = usePage<TradeListingShowPageProps>();

const isRequestRunning = useIsRequestRunning();

const isSellerOfOpenListing = computed(
  () =>
    page.props.listing.isSeller &&
    page.props.listing.status === ListingStatus.OPEN,
);

const declineOffer = () => {
  router.post(
    route('trading.web.offers.decline', { offer: props.offer.id }),
    {},
    { preserveScroll: true },
  );
};

const withdrawOffer = () => {
  router.delete(
    route('trading.web.offers.destroy', { offer: props.offer.id }),
    {
      preserveScroll: true,
    },
  );
};
</script>
