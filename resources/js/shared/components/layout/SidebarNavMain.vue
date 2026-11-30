<template>
  <SidebarGroup>
    <SidebarMenu>
      <template
        v-for="item in items"
        :key="item.title"
      >
        <SidebarMenuItem v-if="!item.subItems">
          <SidebarMenuButton
            as-child
            :tooltip="
              item.dotLabel
                ? `${item.title} · ${item.dotLabel.text}`
                : item.title
            "
            :data-active="isCurrentPage(item.url)"
          >
            <AppNavLink
              :title="item.title"
              :url="item.url"
              :icon="item.icon"
              :dot-label="item.dotLabel"
            />
          </SidebarMenuButton>
        </SidebarMenuItem>
        <Collapsible
          v-else
          as-child
          class="group/collapsible"
          :default-open="
            isAnyCurrentPage(item.subItems.map((subItem) => subItem.url))
          "
        >
          <SidebarMenuItem>
            <CollapsibleTrigger as-child>
              <SidebarMenuButton :tooltip="item.title">
                <component
                  :is="item.icon"
                  v-if="item.icon"
                />
                <span>{{ item.title }}</span>
                <IconChevronRight
                  class="ml-auto transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90"
                />
              </SidebarMenuButton>
            </CollapsibleTrigger>
            <CollapsibleContent>
              <SidebarMenuSub>
                <SidebarMenuSubItem
                  v-for="subItem in item.subItems"
                  :key="subItem.title"
                >
                  <SidebarMenuSubButton
                    as-child
                    class="[&>svg]:text-current"
                    :data-active="isCurrentPage(subItem.url)"
                  >
                    <AppNavLink
                      :title="subItem.title"
                      :url="subItem.url"
                      :icon="subItem.icon"
                    />
                  </SidebarMenuSubButton>
                </SidebarMenuSubItem>
              </SidebarMenuSub>
            </CollapsibleContent>
          </SidebarMenuItem>
        </Collapsible>
      </template>
    </SidebarMenu>
  </SidebarGroup>
</template>

<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import {
  IconArchive,
  IconArrowsExchange,
  IconAward,
  IconBackpack,
  IconBook,
  IconBuildingCastle,
  IconBuildingStore,
  IconChevronRight,
  IconHome,
  IconNurse,
  IconPokeball,
  IconSword,
  IconSwords,
  IconTargetArrow,
  IconTrees,
  IconUserSearch,
  IconUsers,
} from '@tabler/icons-vue';
import { computed } from 'vue';
import AppNavLink from '@/shared/components/layout/AppNavLink.vue';
import {
  Collapsible,
  CollapsibleContent,
  CollapsibleTrigger,
} from '@/shared/components/ui/collapsible';
import {
  SidebarGroup,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
  SidebarMenuSub,
  SidebarMenuSubItem,
  SidebarMenuSubButton,
} from '@/shared/components/ui/sidebar';
import { isCurrentPage } from '@/shared/lib/utils';
import { route } from '@/shared/types/helpers/route';

const page = usePage();

const missionsDotLabel = computed(() => {
  const claimableCount = page.props.missions?.claimableCount ?? 0;

  if (claimableCount === 0) {
    return undefined;
  }

  return {
    text: `${claimableCount} ${claimableCount === 1 ? 'reward' : 'rewards'} to claim`,
    testId: `missions-${claimableCount}-claimable`,
  };
});

const items = computed(() => [
  {
    title: 'Dashboard',
    url: route('dashboard.web.home'),
    icon: IconHome,
  },
  {
    title: 'Explore',
    url: route('exploration.web.index'),
    icon: IconTrees,
  },
  {
    title: 'Your Pokemon',
    url: undefined,
    icon: IconPokeball,
    subItems: [
      {
        title: 'Party',
        url: route('pokemon.web.party'),
        icon: IconPokeball,
      },
      {
        title: 'Box',
        url: route('pokemon.web.box.index'),
        icon: IconArchive,
      },
      {
        title: 'Nursery',
        url: route('pokemon.web.nursery'),
        icon: IconNurse,
      },
    ],
  },
  {
    title: 'Battle',
    url: undefined,
    icon: IconSwords,
    subItems: [
      {
        title: 'Trainers',
        url: route('trainers.web.index'),
        icon: IconUsers,
      },
      {
        title: 'Gyms',
        url: route('trainers.web.gyms.index'),
        icon: IconAward,
      },
      {
        title: 'Battle Tower',
        url: route('battle-tower.web.index'),
        icon: IconBuildingCastle,
      },
    ],
  },
  {
    title: 'Missions',
    url: route('missions.web.index'),
    icon: IconTargetArrow,
    dotLabel: missionsDotLabel.value,
  },
  {
    title: 'Shop',
    url: route('shop.web.index'),
    icon: IconBuildingStore,
  },
  {
    title: 'Inventory',
    url: route('inventory.web.index'),
    icon: IconBackpack,
  },
  {
    title: 'Trading',
    url: route('trading.web.index'),
    icon: IconArrowsExchange,
  },
  {
    title: 'Players',
    url: route('social.web.players.index'),
    icon: IconUserSearch,
  },
  {
    title: 'Pokédex',
    url: route('dex.web.pokedex.index'),
    icon: IconBook,
  },
  {
    title: 'Attackdex',
    url: route('dex.web.attackdex.index'),
    icon: IconSword,
  },
]);

function isAnyCurrentPage(urls: string[]) {
  return urls.some((url) => isCurrentPage(url));
}
</script>
