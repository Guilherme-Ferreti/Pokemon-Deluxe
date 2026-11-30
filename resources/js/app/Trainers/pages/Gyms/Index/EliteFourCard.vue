<template>
  <Card
    v-if="eliteFour.members.length > 0"
    class="gap-4 px-6"
    :data-test="`elite-four-card--${cardState}`"
  >
    <div class="flex flex-wrap items-start justify-between gap-2">
      <div class="flex flex-col gap-0.5">
        <h2 class="text-lg font-semibold">{{ regionLabel }} Elite Four</h2>
        <p
          v-if="isUnlocked"
          class="text-sm text-muted-foreground"
        >
          Four battles, then the Champion, in order, with your party in party
          order. Your party is healed after each battle. Losing or running ends
          the run. Beating the Champion the first time pays ₽
          {{ eliteFour.championPrize.toLocaleString('en-US') }}.
        </p>
      </div>
      <Badge
        v-if="eliteFour.isChampionBeaten"
        variant="outline"
        class="border-amber-400 bg-amber-50 text-amber-700 dark:border-amber-500 dark:bg-amber-950 dark:text-amber-300"
        data-test="elite-four-card__champion-indicator"
      >
        Champion ✓
      </Badge>
    </div>
    <template v-if="isUnlocked">
      <ol class="flex flex-wrap gap-2">
        <li
          v-for="(member, index) in eliteFour.members"
          :key="member.id"
          :class="
            cn(
              'flex flex-[1_1_7rem] flex-col items-center gap-1.5 rounded-lg border p-2.5 text-center text-sm',
              stepState(index) === 'beaten' && 'opacity-60',
              stepState(index) === 'next' && 'border-2 border-primary p-2',
            )
          "
          :data-test="`elite-four-card__step-${index + 1}-item--${stepState(index)}`"
        >
          <TrainerAvatar :trainer="member" />
          <strong>{{ member.name }}</strong>
          <span class="text-xs text-muted-foreground">
            {{
              member.role === TrainerRole.CHAMPION
                ? 'Champion'
                : `Elite Four · ${index + 1}`
            }}
          </span>
          <span
            v-if="stepState(index) === 'beaten'"
            class="text-xs"
          >
            Beaten ✓
          </span>
          <span
            v-else-if="stepState(index) === 'next'"
            class="text-xs font-medium"
          >
            Next
          </span>
        </li>
      </ol>
      <div class="flex flex-wrap items-center gap-2">
        <template v-if="eliteFour.run">
          <Button
            type="button"
            data-test="elite-four-card__continue-button"
            :disabled="isRequestRunning || page.props.isBattleInProgress"
            @click="continueRun"
          >
            Continue: battle {{ nextMemberName }}
          </Button>
          <EliteFourQuitButton
            test-id="elite-four-card__quit"
            :region-label="regionLabel"
            :first-member-name="eliteFour.members[0]?.name ?? null"
            :disabled="page.props.isBattleInProgress"
          />
        </template>
        <template v-else>
          <Button
            type="button"
            data-test="elite-four-card__start-button"
            :variant="eliteFour.isChampionBeaten ? 'outline' : 'default'"
            :disabled="
              isRequestRunning ||
              page.props.isBattleInProgress ||
              eliteFour.activeRunRegion !== null
            "
            @click="startRun"
          >
            {{
              eliteFour.isChampionBeaten
                ? 'Challenge again'
                : 'Start the Elite Four'
            }}
          </Button>
          <span
            v-if="eliteFour.activeRunRegion !== null"
            class="text-sm text-muted-foreground"
          >
            Finish or quit your
            {{ regionLabelOf(eliteFour.activeRunRegion) }} Elite Four run first.
          </span>
          <span
            v-else-if="eliteFour.isChampionBeaten"
            class="text-sm text-muted-foreground"
          >
            You earned ₽
            {{ eliteFour.championPrize.toLocaleString('en-US') }} for beating
            {{ championName }} the first time. Later wins pay no prize.
          </span>
        </template>
      </div>
    </template>
    <p
      v-else
      class="flex items-center gap-3 text-sm text-muted-foreground"
    >
      <IconLock class="size-5 shrink-0" />
      Earn all {{ page.props.gyms.length }} {{ regionLabel }} badges to
      challenge the Elite Four. {{ badgesToGo }} to go.
    </p>
  </Card>
</template>

<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { IconLock } from '@tabler/icons-vue';
import { computed } from 'vue';
import EliteFourQuitButton from '@/shared/components/game/EliteFourQuitButton.vue';
import TrainerAvatar from '@/shared/components/game/TrainerAvatar.vue';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { Card } from '@/shared/components/ui/card';
import { useIsRequestRunning } from '@/shared/composables/useIsRequestRunning';
import { cn } from '@/shared/lib/utils';
import { TrainerRole } from '@/shared/types/enums';
import type { Region } from '@/shared/types/enums';
import { route } from '@/shared/types/helpers/route';
import type { GymsIndexPageProps } from '../../../types/page-props/GymsIndexPageProps';

const page = usePage<GymsIndexPageProps>();

const isRequestRunning = useIsRequestRunning();

const eliteFour = computed(() => page.props.eliteFour);

const regionLabelOf = (region: Region) =>
  page.props.regions.find((option) => option.value === region)?.label ?? '';

const regionLabel = computed(() => regionLabelOf(page.props.region));

const badgesToGo = computed(
  () => page.props.gyms.length - page.props.badgeCount,
);

const isUnlocked = computed(
  () => page.props.gyms.length > 0 && badgesToGo.value === 0,
);

const cardState = computed(() => {
  if (!isUnlocked.value) {
    return 'locked';
  }

  return eliteFour.value.run ? 'in-run' : 'unlocked';
});

const nextMemberName = computed(
  () =>
    eliteFour.value.members[(eliteFour.value.run?.stage ?? 1) - 1]?.name ?? '',
);

const championName = computed(
  () =>
    eliteFour.value.members.find(
      (member) => member.role === TrainerRole.CHAMPION,
    )?.fullName ?? '',
);

const stepState = (index: number) => {
  const stage = eliteFour.value.run?.stage;

  if (stage === undefined) {
    return 'waiting';
  }

  if (index + 1 < stage) {
    return 'beaten';
  }

  return index + 1 === stage ? 'next' : 'waiting';
};

const startRun = () => {
  router.post(
    route('trainers.web.elite-four.start', { region: page.props.region }),
  );
};

const continueRun = () => {
  router.post(route('trainers.web.elite-four.continue'));
};
</script>
