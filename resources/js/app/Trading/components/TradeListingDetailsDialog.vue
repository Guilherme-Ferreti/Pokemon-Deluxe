<template>
  <Dialog v-model:open="isOpen">
    <DialogContent
      class="sm:max-w-lg"
      data-test="trade-listing-details-dialog"
    >
      <DialogHeader>
        <DialogTitle>New listing · details</DialogTitle>
        <DialogDescription>
          {{ hasBackStep ? 'Step 2 of 2.' : 'Choose what you want for it.' }}
        </DialogDescription>
      </DialogHeader>
      <form
        id="trade-listing-details-form"
        class="flex flex-col gap-4"
        @submit.prevent="createListing"
      >
        <div class="flex items-center gap-3 rounded-lg border p-3">
          <SpeciesPortrait
            class="size-12 shrink-0"
            :class="
              pokemon.isShiny && 'ring-2 ring-amber-300 dark:ring-amber-600'
            "
            :url="pokemon.portrait"
            :name="pokemon.name"
          />
          <div class="flex flex-col gap-1">
            <PokemonDisplayName
              class="font-semibold"
              data-test="trade-listing-details-dialog__name"
              :name="pokemon.name"
              :gender="pokemon.gender"
            />
            <div class="flex flex-wrap gap-1">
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
                +{{ pokemon.boost }}
              </Badge>
              <PokemonTypeBadges :types="pokemon.types" />
            </div>
          </div>
        </div>
        <Field :data-invalid="!!form.errors.lookingFor">
          <FieldLabel for="trade-listing-looking-for">
            Looking for
            <span class="font-normal text-muted-foreground">(optional)</span>
          </FieldLabel>
          <Textarea
            id="trade-listing-looking-for"
            v-model="form.lookingFor"
            name="lookingFor"
            placeholder="Shiny Dragon types or boost stones"
            data-test="trade-listing-details-dialog__looking-for-input"
            :maxlength="rules.lookingForMaxLength"
            :aria-invalid="!!form.errors.lookingFor"
          />
          <span class="self-end text-xs text-muted-foreground tabular-nums">
            {{ form.lookingFor.length }} / {{ rules.lookingForMaxLength }}
          </span>
          <FieldError
            v-if="form.errors.lookingFor"
            data-test="error-message"
          >
            {{ form.errors.lookingFor }}
          </FieldError>
        </Field>
        <p class="text-sm">
          <span class="font-semibold tabular-nums">{{
            formatMoney(rules.fee)
          }}</span>
          <span class="text-muted-foreground">
            listing fee, refunded if no one trades within {{ rules.days }} days.
            Kept if you cancel. The Pokémon leaves your party while it's listed.
          </span>
        </p>
        <p
          v-if="!canAffordFee"
          class="text-sm text-destructive"
          data-test="trade-listing-details-dialog__not-enough-money-message"
        >
          You need {{ formatMoney(rules.fee) }} to list a Pokémon.
        </p>
      </form>
      <DialogFooter>
        <Button
          v-if="hasBackStep"
          type="button"
          variant="outline"
          data-test="trade-listing-details-dialog__back-button"
          @click="$emit('back')"
        >
          Back
        </Button>
        <DialogClose
          v-else
          as-child
        >
          <Button
            type="button"
            variant="outline"
          >
            Cancel
          </Button>
        </DialogClose>
        <Button
          type="submit"
          form="trade-listing-details-form"
          data-test="trade-listing-details-dialog__list-button"
          :disabled="!canAffordFee || isRequestRunning"
        >
          List for {{ formatMoney(rules.fee) }}
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>

<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import PokemonDisplayName from '@/shared/components/game/PokemonDisplayName.vue';
import PokemonTypeBadges from '@/shared/components/game/PokemonTypeBadges.vue';
import SpeciesPortrait from '@/shared/components/game/SpeciesPortrait.vue';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import {
  Dialog,
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/shared/components/ui/dialog';
import { Field, FieldError, FieldLabel } from '@/shared/components/ui/field';
import { Textarea } from '@/shared/components/ui/textarea';
import { useIsRequestRunning } from '@/shared/composables/useIsRequestRunning';
import { formatMoney } from '@/shared/lib/utils';
import { route } from '@/shared/types/helpers/route';
import type { ListingRules, PokemonToList } from '../types/PokemonToList';

const props = withDefaults(
  defineProps<{
    pokemon: PokemonToList;
    rules: ListingRules;
    hasBackStep?: boolean;
  }>(),
  { hasBackStep: false },
);

defineEmits<{
  back: [];
}>();

const isOpen = defineModel<boolean>('open', { default: false });

const page = usePage();

const isRequestRunning = useIsRequestRunning();

const form = useForm({
  pokemonId: props.pokemon.id,
  lookingFor: '',
});

const canAffordFee = computed(
  () => (page.props.auth.user?.money ?? 0) >= props.rules.fee,
);

watch(
  () => props.pokemon.id,
  (pokemonId) => {
    form.pokemonId = pokemonId;
    form.clearErrors();
  },
);

const createListing = () => {
  form.post(route('trading.web.listings.store'), {
    preserveScroll: true,
    onSuccess: () => {
      isOpen.value = false;
      form.reset('lookingFor');
    },
  });
};
</script>
