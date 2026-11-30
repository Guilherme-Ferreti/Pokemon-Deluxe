<template>
  <AlertDialog v-model:open="isOpen">
    <AlertDialogTrigger as-child>
      <Button
        type="button"
        variant="outline"
        class="border-destructive/40 text-destructive hover:bg-destructive/10 hover:text-destructive"
        data-test="battle-forfeit-button"
      >
        {{ label }}
      </Button>
    </AlertDialogTrigger>
    <AlertDialogContent data-test="battle-forfeit-button__dialog">
      <AlertDialogHeader>
        <AlertDialogTitle>{{ title }}</AlertDialogTitle>
        <AlertDialogDescription>{{ description }}</AlertDialogDescription>
      </AlertDialogHeader>
      <AlertDialogFooter>
        <AlertDialogCancel>Keep fighting</AlertDialogCancel>
        <AlertDialogAction
          variant="destructive"
          data-test="battle-forfeit-button__confirm-button"
          :disabled="form.processing"
          @click.prevent="forfeit"
        >
          {{ label }}
        </AlertDialogAction>
      </AlertDialogFooter>
    </AlertDialogContent>
  </AlertDialog>
</template>

<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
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
import { BattleType } from '@/shared/types/enums';
import { route } from '@/shared/types/helpers/route';
import type { BattleShowPageProps } from '../../types/page-props/BattleShowPageProps';

const page = usePage<BattleShowPageProps>();

const isOpen = ref(false);

const form = useForm({});

const isWild = computed(() => page.props.battle.type === BattleType.WILD);

const label = computed(() => (isWild.value ? 'Run' : 'Forfeit'));

const opponentName = computed(
  () => page.props.trainer?.shortName ?? 'your opponent',
);

const wording = computed(() => {
  switch (page.props.battle.type) {
    case BattleType.WILD:
      return {
        title: `Run from the wild ${page.props.opponent.name}?`,
        description:
          "You won't get anything for this battle. Your Pokémon are healed either way.",
      };
    case BattleType.GYM:
      return {
        title: `Forfeit against ${opponentName.value}?`,
        description:
          'Forfeiting counts as a loss: no money and no badge, but your Pokémon keep the XP they earned.',
      };
    case BattleType.ELITE_FOUR:
      return {
        title: `Forfeit against ${opponentName.value}?`,
        description: `Forfeiting counts as a loss and ends your Elite Four run. Next time you start again from ${page.props.eliteFourRun?.firstMemberName ?? 'the first member'}.`,
      };
    case BattleType.BATTLE_TOWER:
      return {
        title: page.props.towerRun
          ? `Forfeit floor ${page.props.towerRun.floor.toLocaleString('en-US')}?`
          : 'Forfeit this floor?',
        description:
          'Forfeiting counts as a loss and ends your Tower run. Your saved XP and Battle Points are paid out.',
      };
    default:
      return {
        title: `Forfeit against ${opponentName.value}?`,
        description:
          'Forfeiting counts as a loss: no money, but your Pokémon keep the XP for opponents they knocked out.',
      };
  }
});

const title = computed(() => wording.value.title);

const description = computed(() => wording.value.description);

function forfeit(): void {
  form.post(route('battle.web.forfeit'), {
    preserveScroll: true,
    onSuccess: () => {
      isOpen.value = false;
    },
  });
}
</script>
