<template>
  <Card
    class="flex-col gap-6 p-6 sm:flex-row"
    data-test="trade-listing-hero"
  >
    <SpeciesSprite
      class="size-32 shrink-0 self-center sm:self-start"
      :url="pokemon.frontSprite"
      :name="pokemon.name"
    />
    <div class="flex min-w-0 flex-1 flex-col gap-3">
      <div class="flex flex-wrap items-center gap-2">
        <h1
          class="text-2xl font-bold text-foreground"
          data-test="trade-listing-hero__name"
        >
          <PokemonDisplayName
            :name="pokemon.name"
            :gender="pokemon.gender"
          />
        </h1>
        <Badge
          data-test="trade-listing-hero__status"
          :variant="
            listing.status === ListingStatus.TRADED ? 'default' : 'outline'
          "
        >
          {{ statusLabel }}
        </Badge>
      </div>
      <div class="flex flex-wrap gap-1.5">
        <Badge
          variant="secondary"
          class="tabular-nums"
        >
          Lv {{ pokemon.level }}
        </Badge>
        <Badge
          variant="secondary"
          class="tabular-nums"
        >
          Boost +{{ pokemon.boost }}
        </Badge>
        <PokemonTypeBadges :types="pokemon.types" />
      </div>
      <ul
        v-if="pokemon.activeMoves.length > 0"
        class="flex flex-wrap gap-1.5"
      >
        <li
          v-for="move in pokemon.activeMoves"
          :key="move.id"
        >
          <PokemonDetailsMoveChip :move="move" />
        </li>
      </ul>
      <blockquote
        v-if="listing.lookingFor"
        class="border-l-2 pl-3 text-sm"
        data-test="trade-listing-hero__looking-for"
      >
        <span class="block text-xs text-muted-foreground">Looking for</span>
        {{ listing.lookingFor }}
      </blockquote>
      <p
        class="text-sm text-muted-foreground"
        data-test="trade-listing-hero__meta"
      >
        Listed by
        <PlayerNameLink
          :id="listing.sellerId"
          data-test="trade-listing-hero__seller-link"
          :name="listing.sellerName"
        />
        <template v-if="listing.timeLeft">
          · Expires in {{ listing.timeLeft }}
        </template>
        <template v-else-if="listing.tradedTo">
          · Traded to
          <PlayerNameLink
            v-if="listing.tradedToId"
            :id="listing.tradedToId"
            :name="listing.tradedTo ?? ''"
          />
          on {{ listing.tradedOn }}
        </template>
      </p>
      <div class="flex flex-wrap gap-2">
        <PokemonDetailsDialog :pokemon="pokemon">
          <Button
            type="button"
            variant="ghost"
            data-test="trade-listing-hero__details-button"
          >
            All details
          </Button>
        </PokemonDetailsDialog>
        <TradeOfferDialog v-if="page.props.canMakeOffer" />
        <TradeListingCancelDialog
          v-if="listing.isSeller && listing.status === ListingStatus.OPEN"
        />
      </div>
    </div>
  </Card>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PlayerNameLink from '@/shared/components/game/PlayerNameLink.vue';
import PokemonDetailsDialog from '@/shared/components/game/PokemonDetailsDialog.vue';
import PokemonDetailsMoveChip from '@/shared/components/game/PokemonDetailsMoveChip.vue';
import PokemonDisplayName from '@/shared/components/game/PokemonDisplayName.vue';
import PokemonTypeBadges from '@/shared/components/game/PokemonTypeBadges.vue';
import SpeciesSprite from '@/shared/components/game/SpeciesSprite.vue';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { Card } from '@/shared/components/ui/card';
import { ListingStatus } from '@/shared/types/enums';
import type { TradeListingShowPageProps } from '../../../types/page-props/TradeListingShowPageProps';
import TradeListingCancelDialog from './TradeListingCancelDialog.vue';
import TradeOfferDialog from './TradeOfferDialog.vue';

const page = usePage<TradeListingShowPageProps>();

const listing = computed(() => page.props.listing);

const pokemon = computed(() => page.props.listing.pokemon);

const statusLabels: Record<ListingStatus, string> = {
  [ListingStatus.OPEN]: 'Open',
  [ListingStatus.TRADED]: 'Traded',
  [ListingStatus.CANCELLED]: 'Cancelled',
  [ListingStatus.EXPIRED]: 'Expired',
};

const statusLabel = computed(() => statusLabels[listing.value.status]);
</script>
