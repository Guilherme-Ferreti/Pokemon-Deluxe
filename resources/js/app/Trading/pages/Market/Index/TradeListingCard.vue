<template>
  <Card
    class="h-full items-center gap-2 p-4 text-center"
    :class="
      listing.pokemon.isShiny && 'ring-1 ring-amber-300 dark:ring-amber-700'
    "
    :data-test="`trade-listing-${listing.id}-card`"
  >
    <SpeciesSprite
      class="size-20"
      :url="listing.pokemon.frontSprite"
      :name="listing.pokemon.name"
    />
    <p
      class="font-semibold"
      :class="
        listing.pokemon.isShiny
          ? 'text-amber-700 dark:text-amber-300'
          : 'text-foreground'
      "
      :data-test="`trade-listing-${listing.id}-card__name`"
    >
      <Link
        class="hover:underline"
        :href="listingUrl"
      >
        <PokemonDisplayName
          :name="listing.pokemon.name"
          :gender="listing.pokemon.gender"
        />
      </Link>
    </p>
    <div class="flex flex-wrap justify-center gap-1">
      <Badge
        variant="secondary"
        class="tabular-nums"
      >
        Lv {{ listing.pokemon.level }}
      </Badge>
      <Badge
        variant="secondary"
        class="tabular-nums"
      >
        +{{ listing.pokemon.boost }}
      </Badge>
    </div>
    <PokemonTypeBadges
      class="justify-center"
      :types="listing.pokemon.types"
    />
    <span class="text-xs text-muted-foreground">
      by {{ listing.sellerName }}
    </span>
    <div
      class="flex w-full justify-between text-xs text-muted-foreground"
      :data-test="`trade-listing-${listing.id}-card__meta`"
    >
      <span class="tabular-nums">
        {{ listing.offerCount }}
        {{ listing.offerCount === 1 ? 'offer' : 'offers' }}
      </span>
      <span>{{ listing.timeLeft }} left</span>
    </div>
    <div class="mt-auto grid w-full grid-cols-2 gap-2">
      <PokemonDetailsDialog :pokemon="listing.pokemon">
        <Button
          type="button"
          variant="ghost"
          size="sm"
          :data-test="`trade-listing-${listing.id}-card__details-button`"
        >
          Details
        </Button>
      </PokemonDetailsDialog>
      <Button
        variant="outline"
        size="sm"
        as-child
      >
        <Link
          :href="listingUrl"
          :data-test="`trade-listing-${listing.id}-card__view-link`"
        >
          View
        </Link>
      </Button>
    </div>
  </Card>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import PokemonDetailsDialog from '@/shared/components/game/PokemonDetailsDialog.vue';
import PokemonDisplayName from '@/shared/components/game/PokemonDisplayName.vue';
import PokemonTypeBadges from '@/shared/components/game/PokemonTypeBadges.vue';
import SpeciesSprite from '@/shared/components/game/SpeciesSprite.vue';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { Card } from '@/shared/components/ui/card';
import { route } from '@/shared/types/helpers/route';
import type { TradeListingSummary } from '../../../types/page-props/TradeMarketIndexPageProps';

const props = defineProps<{
  listing: TradeListingSummary;
}>();

const listingUrl = computed(() =>
  route('trading.web.listings.show', { listing: props.listing.id }),
);
</script>
