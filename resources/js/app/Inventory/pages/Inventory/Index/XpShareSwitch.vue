<template>
  <FieldLabel
    for="xp-share-switch"
    data-test="xp-share-switch"
  >
    <Field orientation="horizontal">
      <FieldContent>
        <FieldTitle>Share XP with the whole party</FieldTitle>
        <FieldDescription>
          Turn it off to train only the Pokémon that fight.
        </FieldDescription>
      </FieldContent>
      <Switch
        id="xp-share-switch"
        data-test="xp-share-switch__toggle-button"
        :model-value="page.props.isXpShareEnabled"
        :disabled="isRequestRunning"
        @update:model-value="setXpShare"
      />
    </Field>
  </FieldLabel>
</template>

<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import {
  Field,
  FieldContent,
  FieldDescription,
  FieldLabel,
  FieldTitle,
} from '@/shared/components/ui/field';
import { Switch } from '@/shared/components/ui/switch';
import { useIsRequestRunning } from '@/shared/composables/useIsRequestRunning';
import { route } from '@/shared/types/helpers/route';
import type { InventoryIndexPageProps } from '../../../types/page-props/InventoryIndexPageProps';

const page = usePage<InventoryIndexPageProps>();

const form = useForm({ isEnabled: false });

const isRequestRunning = useIsRequestRunning();

const setXpShare = (isEnabled: boolean) => {
  form.isEnabled = isEnabled;

  form.post(route('inventory.web.xp-share'), { preserveScroll: true });
};
</script>
