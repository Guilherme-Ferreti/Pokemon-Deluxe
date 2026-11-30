<template>
  <Card
    class="animate-in delay-500 duration-450 fill-mode-both fade-in slide-in-from-bottom-4 motion-reduce:animate-none"
    data-test="battle-result-card"
  >
    <CardHeader v-if="heading">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <CardTitle
          class="text-xl font-bold sm:text-2xl"
          data-test="battle-result-card__title"
        >
          {{ heading.title }}
        </CardTitle>
        <Badge
          v-if="heading.badge"
          variant="outline"
          class="border-amber-400 bg-amber-50 text-amber-700 dark:border-amber-500 dark:bg-amber-950 dark:text-amber-300"
          data-test="battle-result-card__title-badge-indicator"
        >
          {{ heading.badge }}
        </Badge>
      </div>
      <CardDescription
        v-if="heading.description"
        data-test="battle-result-card__description"
      >
        {{ heading.description }}
      </CardDescription>
    </CardHeader>
    <CardContent class="flex flex-col gap-4">
      <BattleResultRewards />
      <section
        v-if="experienceRows.length > 0"
        class="flex flex-col gap-2"
        aria-labelledby="battle-result-card-xp-title"
      >
        <h3
          id="battle-result-card-xp-title"
          class="text-sm font-semibold"
        >
          {{ experienceTitle }}
        </h3>
        <ul
          class="flex flex-col gap-2"
          data-test="battle-result-card__xp-gains-list"
        >
          <li
            v-for="(row, index) in experienceRows"
            :key="index"
            class="flex items-center gap-3 rounded-lg border px-3 py-2.5 text-sm"
            :data-test="`battle-result-card__xp-gain-${index + 1}-item`"
          >
            <SpeciesPortrait
              class="size-10 shrink-0"
              :url="row.portrait"
              :name="row.name"
            />
            <span
              class="flex min-w-0 flex-1 flex-wrap items-center gap-x-1.5 gap-y-1"
            >
              <PokemonDisplayName
                class="font-semibold wrap-anywhere"
                :name="row.name"
                :gender="row.gender"
              />
              <span
                v-if="row.isAtMaxLevel"
                class="text-muted-foreground"
              >
                Max level
              </span>
              <span
                v-else
                class="font-semibold text-green-700 tabular-nums dark:text-green-400"
              >
                {{ row.experienceText }}
              </span>
              <span
                v-if="row.isFromExperienceShare"
                class="text-muted-foreground"
              >
                via XP Share
              </span>
              <Badge
                v-if="row.levelText"
                variant="outline"
                class="ml-auto rounded-md bg-card text-sm font-semibold"
              >
                {{ row.levelText }}
              </Badge>
            </span>
          </li>
        </ul>
        <p
          v-if="isTowerFloorCleared"
          class="text-xs text-muted-foreground"
        >
          Tower XP is paid when the run ends (lost, quit or floor
          {{ page.props.towerRun?.topFloor.toLocaleString('en-US') }}).
        </p>
      </section>
      <p
        v-else
        class="rounded-lg bg-muted p-3 text-sm text-muted-foreground"
        data-test="battle-result-card__no-experience-empty-state"
      >
        {{ noExperienceMessage }}
      </p>
    </CardContent>
    <CardFooter class="flex flex-wrap justify-end gap-2">
      <template v-if="isEliteFourRunActive && page.props.eliteFourRun">
        <EliteFourQuitButton
          test-id="battle-result-card__quit-elite-four"
          :region-label="page.props.eliteFourRun.regionLabel"
          :first-member-name="page.props.eliteFourRun.firstMemberName"
        />
        <Button
          type="button"
          data-test="battle-result-card__next-elite-four-button"
          :disabled="continueForm.processing"
          @click="continueForm.post(route('trainers.web.elite-four.continue'))"
        >
          Next: {{ page.props.eliteFourRun.nextOpponentName }}
        </Button>
      </template>
      <template v-else-if="isTowerFloorCleared">
        <Button
          as-child
          variant="outline"
        >
          <Link
            data-test="battle-result-card__back-to-tower-link"
            :href="route('battle-tower.web.index')"
          >
            Back to the Tower
          </Link>
        </Button>
        <Button
          type="button"
          data-test="battle-result-card__next-floor-button"
          :disabled="continueForm.processing"
          @click="continueForm.post(route('battle-tower.web.runs.climb'))"
        >
          Next floor
        </Button>
      </template>
      <template v-else-if="page.props.battle.type === BattleType.BATTLE_TOWER">
        <Button as-child>
          <Link
            data-test="battle-result-card__back-to-tower-link"
            :href="route('battle-tower.web.index')"
          >
            Back to the Tower
          </Link>
        </Button>
      </template>
      <template v-else-if="page.props.battle.type === BattleType.WILD">
        <Button
          v-if="page.props.result?.caughtPokemon"
          as-child
          :variant="page.props.battle.area ? 'outline' : 'default'"
        >
          <Link
            data-test="battle-result-card__view-pokemon-link"
            :href="route('pokemon.web.box.index')"
          >
            View {{ page.props.result.caughtPokemon.name }}
          </Link>
        </Button>
        <Button
          v-else
          as-child
          :variant="page.props.battle.area ? 'outline' : 'default'"
        >
          <Link :href="route('dashboard.web.home')">Back to Dashboard</Link>
        </Button>
        <Button
          v-if="page.props.battle.area"
          type="button"
          data-test="battle-result-card__keep-exploring-button"
          :disabled="keepExploringForm.processing"
          @click="handleKeepExploring(page.props.battle.area)"
        >
          Keep exploring
        </Button>
      </template>
      <template v-else>
        <Button
          as-child
          variant="outline"
        >
          <Link :href="route('dashboard.web.home')">Back to Dashboard</Link>
        </Button>
        <Button as-child>
          <Link
            v-if="page.props.battle.type === BattleType.TRAINER"
            data-test="battle-result-card__back-to-trainers-link"
            :href="route('trainers.web.index')"
          >
            Back to Trainers
          </Link>
          <Link
            v-else
            data-test="battle-result-card__back-to-gyms-link"
            :href="route('trainers.web.gyms.index')"
          >
            Back to Gyms
          </Link>
        </Button>
      </template>
    </CardFooter>
  </Card>
</template>

<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import EliteFourQuitButton from '@/shared/components/game/EliteFourQuitButton.vue';
import PokemonDisplayName from '@/shared/components/game/PokemonDisplayName.vue';
import SpeciesPortrait from '@/shared/components/game/SpeciesPortrait.vue';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import {
  Card,
  CardContent,
  CardDescription,
  CardFooter,
  CardHeader,
  CardTitle,
} from '@/shared/components/ui/card';
import {
  BattleStatus,
  BattleType,
  EliteFourRunStatus,
} from '@/shared/types/enums';
import type { Area, PokemonGender } from '@/shared/types/enums';
import { route } from '@/shared/types/helpers/route';
import type { BattleShowPageProps } from '../../types/page-props/BattleShowPageProps';
import BattleResultRewards from './BattleResultRewards.vue';

type Heading = { title: string; description: string | null; badge?: string };

type EndedStatus = Exclude<BattleStatus, BattleStatus.ONGOING>;

type ExperienceRow = {
  name: string;
  portrait: string | null;
  gender: PokemonGender;
  experienceText: string;
  levelText: string | null;
  isAtMaxLevel: boolean;
  isFromExperienceShare: boolean;
};

const page = usePage<BattleShowPageProps>();

const keepExploringForm = useForm();

const continueForm = useForm();

function handleKeepExploring(area: Area) {
  keepExploringForm.post(route('exploration.web.explore', { area }));
}

const isEliteFourRunActive = computed(
  () =>
    page.props.battle.status === BattleStatus.WON &&
    page.props.eliteFourRun?.status === EliteFourRunStatus.ACTIVE,
);

const isTowerFloorCleared = computed(
  () =>
    page.props.battle.status === BattleStatus.WON &&
    page.props.towerRun?.isRunActive === true,
);

const isTowerRunOver = computed(
  () => page.props.towerRun !== null && !page.props.towerRun.isRunActive,
);

const experienceTitle = computed(() => {
  if (isTowerRunOver.value) {
    return 'XP from this run, paid now';
  }

  return isTowerFloorCleared.value
    ? 'XP saved for the end of the run'
    : 'XP gained';
});

const experienceRows = computed<ExperienceRow[]>(() => {
  if (isTowerRunOver.value) {
    return (page.props.towerRun?.paidExperience ?? []).map((member) => ({
      name: member.name,
      portrait: member.portrait,
      gender: member.gender,
      experienceText: `+${member.earnedExperience.toLocaleString('en-US')} XP`,
      levelText:
        member.levelBefore !== null &&
        member.levelAfter !== null &&
        member.levelAfter > member.levelBefore
          ? `Lv ${member.levelBefore} → ${member.levelAfter}`
          : null,
      isAtMaxLevel: false,
      isFromExperienceShare: false,
    }));
  }

  return (page.props.result?.experienceGains ?? []).map((gain) => ({
    name: gain.name,
    portrait: gain.portrait,
    gender: gain.gender,
    experienceText: `+${gain.earnedExperience.toLocaleString('en-US')} XP${isTowerFloorCleared.value ? ' saved' : ''}`,
    levelText:
      gain.levelAfter > gain.levelBefore
        ? `Level up! ${gain.levelBefore} → ${gain.levelAfter}`
        : null,
    isAtMaxLevel: gain.isAtMaxLevel,
    isFromExperienceShare: gain.isFromExperienceShare,
  }));
});

const noExperienceMessage = computed(() => {
  if (page.props.trainer) {
    return `No XP this time: none of ${page.props.trainer.shortName}'s Pokémon were knocked out.`;
  }

  return page.props.battle.status === BattleStatus.LOST
    ? `No XP this time: the wild ${page.props.opponent.name} wasn't knocked out.`
    : `No XP this time: the wild ${page.props.opponent.name} wasn't knocked out or caught.`;
});

const opponentName = computed(() => page.props.opponent.name);

const isWon = computed(() => page.props.battle.status === BattleStatus.WON);

const caughtDescription = computed(() => {
  const caughtPokemon = page.props.result?.caughtPokemon;

  if (!caughtPokemon) {
    return null;
  }

  const { pokeballName, isInParty } = caughtPokemon;
  const article = /^[aeiou]/i.test(pokeballName) ? 'an' : 'a';
  const destination = isInParty
    ? 'added to your party'
    : 'sent to your Box (your party is full)';

  return `Caught with ${article} ${pokeballName} · ${destination}.`;
});

const wildHeadings = computed<Record<EndedStatus, Heading>>(() => ({
  [BattleStatus.WON]: {
    title: 'You won!',
    description: `The wild ${opponentName.value} fainted.`,
  },
  [BattleStatus.LOST]: {
    title: `You lost to the wild ${opponentName.value}`,
    description: null,
  },
  [BattleStatus.FORFEITED]: {
    title: 'You got away safely',
    description: null,
  },
  [BattleStatus.CAUGHT]: {
    title: `Gotcha! ${opponentName.value} was caught`,
    description: caughtDescription.value,
  },
}));

const formatNumber = (value: number) => value.toLocaleString('en-US');

const plural = (count: number, word: string) =>
  `${formatNumber(count)} ${word}${count === 1 ? '' : 's'}`;

const towerHeading = computed<Heading | null>(() => {
  const run = page.props.towerRun;

  if (!run) {
    return null;
  }

  if (!run.isRunActive) {
    return {
      title:
        isWon.value && run.floorsClimbed >= run.topFloor
          ? 'You reached the top of the Tower!'
          : `Run over at floor ${formatNumber(run.floor)}`,
      description: `You climbed ${plural(run.floorsClimbed, 'floor')} and earned ${plural(run.battlePointsEarned, 'Battle Point')}.`,
      badge: run.isNewBest ? 'New best floor!' : undefined,
    };
  }

  const upcoming =
    run.nextCheckpoint > run.topFloor
      ? `top floor at ${formatNumber(run.topFloor)}`
      : `checkpoint at floor ${formatNumber(run.nextCheckpoint)} (full heal)`;

  return {
    title: `Floor ${formatNumber(run.floor)} cleared!`,
    description: run.isCheckpointCleared
      ? `Checkpoint! Your team was fully healed. Next: floor ${formatNumber(run.nextFloor)} · ${upcoming}.`
      : `Next: floor ${formatNumber(run.nextFloor)} · ${upcoming}. HP carries over.`,
  };
});

const eliteFourHeading = computed<Heading | null>(() => {
  const run = page.props.eliteFourRun;

  if (!run) {
    return null;
  }

  if (!isWon.value) {
    return {
      title: `You lost to ${page.props.trainer?.name ?? run.opponentName}`,
      description: `No money this time. Your Elite Four run is over: next time you start again from ${run.firstMemberName}.`,
    };
  }

  if (run.status === EliteFourRunStatus.WON) {
    return {
      title: `You're the ${run.regionLabel} Champion!`,
      description: `You beat ${run.opponentName}.`,
      badge: `${run.regionLabel} Champion ✓`,
    };
  }

  return {
    title: `You beat ${run.opponentName}!`,
    description: `${run.beatenCount} of ${run.stageCount} beaten. Your party is healed before the next battle.`,
  };
});

const trainerHeading = computed<Heading | null>(() => {
  const trainer = page.props.trainer;

  if (!trainer) {
    return null;
  }

  return isWon.value
    ? { title: `You beat ${trainer.name}!`, description: null }
    : {
        title: `You lost to ${trainer.name}`,
        description: 'No money this time.',
      };
});

const heading = computed<Heading | null>(() => {
  const status = page.props.battle.status;

  if (status === BattleStatus.ONGOING) {
    return null;
  }

  switch (page.props.battle.type) {
    case BattleType.WILD:
      return wildHeadings.value[status];
    case BattleType.BATTLE_TOWER:
      return towerHeading.value ?? trainerHeading.value;
    case BattleType.ELITE_FOUR:
      return eliteFourHeading.value ?? trainerHeading.value;
    default:
      return trainerHeading.value;
  }
});
</script>
