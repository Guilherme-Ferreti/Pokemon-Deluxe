<template>
  <Popover @update:open="(open) => open && loadNotifications()">
    <PopoverTrigger as-child>
      <Button
        type="button"
        variant="ghost"
        size="icon"
        class="relative"
        data-test="notification-bell__open-button"
        :aria-label="
          unreadCount > 0
            ? `Notifications, ${unreadCount} unread`
            : 'Notifications'
        "
      >
        <IconBell />
        <span
          v-if="unreadCount > 0"
          class="absolute top-0.5 right-0 flex h-4 min-w-4 items-center justify-center rounded-full bg-destructive px-1 text-[10px] leading-none font-semibold text-white tabular-nums"
          aria-hidden="true"
          data-test="notification-bell__unread-count"
        >
          {{ unreadCount > 99 ? '99+' : unreadCount }}
        </span>
      </Button>
    </PopoverTrigger>
    <PopoverContent
      align="end"
      class="flex w-[min(22rem,calc(100vw-2rem))] flex-col gap-1 p-2"
      aria-label="Notifications"
      data-test="notification-bell__popover"
    >
      <div class="flex items-center justify-between gap-2 px-2 py-1">
        <h2 class="text-sm font-semibold">Notifications</h2>
        <Button
          v-if="unreadCount > 0"
          type="button"
          variant="ghost"
          size="sm"
          data-test="notification-bell__mark-all-read-button"
          :disabled="isMarkingRead"
          @click="markAllAsRead"
        >
          Mark all as read
        </Button>
      </div>
      <div
        v-if="notifications === null"
        class="flex flex-col gap-2 p-2"
      >
        <Skeleton
          v-for="index in 3"
          :key="index"
          class="h-9 w-full"
        />
      </div>
      <p
        v-else-if="notifications.length === 0"
        class="px-2 py-6 text-center text-sm text-muted-foreground"
        data-test="notification-bell__empty-state"
      >
        No notifications yet
      </p>
      <ul
        v-else
        class="flex max-h-96 flex-col overflow-y-auto"
        data-test="notification-bell__list"
      >
        <li
          v-for="notification in notifications"
          :key="notification.id"
        >
          <component
            :is="notification.url ? Link : 'div'"
            class="flex items-start gap-2.5 rounded-md p-2"
            :href="notification.url ?? undefined"
            :class="notification.url && 'hover:bg-muted'"
            :data-test="`notification-bell__notification-${notification.id}-item`"
          >
            <span
              class="mt-1.5 size-2 shrink-0 rounded-full"
              :class="notification.isRead ? 'bg-transparent' : 'bg-primary'"
            />
            <span class="flex flex-col gap-0.5">
              <span class="text-sm">{{ notification.message }}</span>
              <span class="text-xs text-muted-foreground">
                {{ notification.timeAgo }}
              </span>
              <span
                v-if="!notification.isRead"
                class="sr-only"
              >
                Unread
              </span>
            </span>
          </component>
        </li>
      </ul>
    </PopoverContent>
  </Popover>
</template>

<script setup lang="ts">
import { Link, router, useHttp, usePage } from '@inertiajs/vue3';
import { IconBell } from '@tabler/icons-vue';
import { computed, ref } from 'vue';
import { Button } from '@/shared/components/ui/button';
import {
  Popover,
  PopoverContent,
  PopoverTrigger,
} from '@/shared/components/ui/popover';
import { Skeleton } from '@/shared/components/ui/skeleton';
import { route } from '@/shared/types/helpers/route';
import type { AppNotification } from '@/shared/types/response';

const page = usePage();

const unreadCount = computed(() => page.props.notifications?.unreadCount ?? 0);

const notifications = ref<AppNotification[] | null>(null);

const isMarkingRead = ref(false);

const http = useHttp({});

const loadNotifications = () => {
  http.get(route('notifications.web.index'), {
    onSuccess: (response) => {
      notifications.value = response as AppNotification[];
    },
  });
};

const markAllAsRead = () => {
  router.post(
    route('notifications.web.read'),
    {},
    {
      preserveScroll: true,
      preserveState: true,
      only: ['notifications'],
      onStart: () => (isMarkingRead.value = true),
      onFinish: () => (isMarkingRead.value = false),
      onSuccess: () => {
        notifications.value =
          notifications.value?.map((notification) => ({
            ...notification,
            isRead: true,
          })) ?? null;
      },
    },
  );
};
</script>
