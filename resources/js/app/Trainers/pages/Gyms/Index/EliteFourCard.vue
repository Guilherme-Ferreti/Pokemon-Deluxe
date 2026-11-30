<template>
  <Card
    v-if="page.props.eliteFour.members.length > 0"
    class="gap-4 px-6"
    :data-test="`elite-four-card--${isUnlocked ? 'unlocked' : 'locked'}`"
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
          the run.
        </p>
      </div>
      <Badge
        v-if="page.props.eliteFour.isChampionBeaten"
        variant="outline"
        class="border-amber-400 bg-amber-50 text-amber-700 dark:border-amber-500 dark:bg-amber-950 dark:text-amber-300"
        data-test="elite-four-card__champion-indicator"
      >
        Champion ✓
      </Badge>
    </div>
    <ol
      v-if="isUnlocked"
      class="flex flex-wrap gap-2"
    >
      <li
        v-for="(member, index) in page.props.eliteFour.members"
        :key="member.id"
        class="flex flex-[1_1_7rem] flex-col items-center gap-1.5 rounded-lg border p-2.5 text-center text-sm"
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
      </li>
    </ol>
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
import { usePage } from '@inertiajs/vue3';
import { IconLock } from '@tabler/icons-vue';
import { computed } from 'vue';
import { Badge } from '@/shared/components/ui/badge';
import { Card } from '@/shared/components/ui/card';
import { TrainerRole } from '@/shared/types/enums';
import TrainerAvatar from '../../../components/TrainerAvatar.vue';
import type { GymsIndexPageProps } from '../../../types/page-props/GymsIndexPageProps';

const page = usePage<GymsIndexPageProps>();

const regionLabel = computed(
  () =>
    page.props.regions.find((region) => region.value === page.props.region)
      ?.label ?? '',
);

const badgesToGo = computed(
  () => page.props.gyms.length - page.props.badgeCount,
);

const isUnlocked = computed(
  () => page.props.gyms.length > 0 && badgesToGo.value === 0,
);
</script>
