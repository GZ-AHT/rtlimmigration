<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import EmptyState from '@/components/panel/EmptyState.vue';
import NotificationItem from '@/components/panel/NotificationItem.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    clear,
    index as notificationsIndex,
    readAll,
} from '@/routes/notifications';

/** Bell with unread indicator and the latest notifications (REQ §1, §20). */
const page = usePage();
const unread = computed(() => page.props.notifications?.unread ?? 0);
const recent = computed(() => page.props.notifications?.recent ?? []);

// Near real time without a websocket server (REQ §20): every 45 seconds,
// only while this tab is visible, refresh the unread count and latest items.
const POLL_MS = 45_000;
let timer: number | undefined;

function refresh(): void {
    if (document.visibilityState === 'visible') {
        router.reload({
            only: ['notifications'],
        });
    }
}

onMounted(() => {
    timer = window.setInterval(refresh, POLL_MS);
    document.addEventListener('visibilitychange', refresh);
});

onBeforeUnmount(() => {
    window.clearInterval(timer);
    document.removeEventListener('visibilitychange', refresh);
});

function markAllRead(): void {
    router.post(readAll().url, {}, { preserveScroll: true });
}

function clearAll(): void {
    router.post(clear().url, {}, { preserveScroll: true });
}
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger
            class="relative grid size-9 place-items-center rounded-lg text-muted-foreground hover:bg-accent hover:text-accent-foreground"
            :aria-label="
                unread ? `Notifications, ${unread} unread` : 'Notifications'
            "
        >
            <AppIcon name="notifications" />
            <span
                v-if="unread"
                class="absolute top-1 right-1 grid h-4 min-w-4 place-items-center rounded-full bg-primary px-1 text-[9px] font-bold text-primary-foreground"
                >{{ unread > 9 ? '9+' : unread }}</span
            >
        </DropdownMenuTrigger>
        <DropdownMenuContent
            align="end"
            class="w-[340px] max-w-[calc(100vw-2rem)] p-1.5"
        >
            <div class="flex items-center justify-between px-3 pt-1.5 pb-2">
                <p class="font-display text-sm font-bold">Notifications</p>
                <div class="flex items-center gap-3">
                    <button
                        v-if="unread"
                        type="button"
                        class="text-xs font-semibold text-primary hover:underline"
                        @click="markAllRead"
                    >
                        Mark all read
                    </button>
                    <button
                        v-if="recent.length"
                        type="button"
                        class="text-xs font-semibold text-muted-foreground hover:text-foreground hover:underline"
                        @click="clearAll"
                    >
                        Clear
                    </button>
                </div>
            </div>
            <EmptyState
                v-if="!recent.length"
                icon="notifications_off"
                title="You're all caught up"
                description="Payment and application updates will appear here."
            />
            <div v-else class="flex flex-col">
                <NotificationItem
                    v-for="n in recent"
                    :key="n.id"
                    :notification="n"
                    compact
                />
            </div>
            <Link
                :href="notificationsIndex()"
                class="mt-1 block rounded-lg border-t px-3 py-2.5 text-center text-xs font-semibold text-muted-foreground hover:text-foreground"
            >
                View all notifications
            </Link>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
