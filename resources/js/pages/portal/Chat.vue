<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import MessageThread from '@/components/chat/MessageThread.vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import EmptyState from '@/components/panel/EmptyState.vue';
import PanelCard from '@/components/panel/PanelCard.vue';
import StatusBadge from '@/components/panel/StatusBadge.vue';
import { chat } from '@/routes/portal';
import {
    index as messagesIndex,
    store as messagesStore,
} from '@/routes/portal/chat/messages';
import type { ChatComposerLimits, PortalThread } from '@/types';

defineProps<{
    counselor: string | null;
    thread: (PortalThread & { unread: number; status: string | null }) | null;
    composer: ChatComposerLimits;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Live chat', href: chat() }] },
});

const me = computed(() => usePage().props.auth.user?.name ?? 'You');
</script>

<template>
    <Head title="Live chat" />

    <!-- Messenger-style: the card fills the screen, only the messages scroll. -->
    <section
        v-if="thread"
        class="flex h-[calc(100dvh-8.5rem)] min-h-[420px] flex-col overflow-hidden rounded-xl border bg-card text-card-foreground shadow-sm md:h-[calc(100dvh-10rem)]"
    >
        <header class="flex items-center gap-3 border-b px-4 py-3 sm:px-5">
            <span
                class="grid size-10 shrink-0 place-items-center rounded-full bg-primary/15 text-primary"
                aria-hidden="true"
                ><AppIcon name="support_agent" :size="22"
            /></span>
            <div class="min-w-0 flex-1">
                <h1
                    class="truncate font-display text-[16px] leading-tight font-bold"
                >
                    {{ counselor ?? 'Our support team' }}
                </h1>
                <p class="truncate text-[12px] text-muted-foreground">
                    {{
                        composer.max_files > 0
                            ? 'Write any time. You can attach documents.'
                            : 'Write any time. Your counselor replies here.'
                    }}
                </p>
            </div>
            <StatusBadge
                v-if="thread.unread"
                :label="`${thread.unread} new`"
                tone="info"
            />
        </header>
        <div class="flex min-h-0 flex-1 flex-col px-4 pb-4 sm:px-5">
            <MessageThread
                :thread="thread"
                :messages-url="messagesIndex.url()"
                :send-url="messagesStore.url()"
                perspective="student"
                :sender-name="me"
                :composer="composer"
                :can-reply="true"
                compact
                empty-text="No messages yet. Ask your counselor anything about your visa, admission, payments or documents."
            />
        </div>
    </section>

    <PanelCard v-else>
        <EmptyState
            icon="forum"
            title="Messages aren't available yet"
            description="Your student record is still being set up. Please contact your counselor by email or phone."
        />
    </PanelCard>
</template>
