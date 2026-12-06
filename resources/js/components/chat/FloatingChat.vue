<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';
import MessageThread from '@/components/chat/MessageThread.vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import { headers } from '@/composables/useMessageThread';
import { relativeTime } from '@/lib/format';
import type { ChatComposerLimits, PortalThread } from '@/types';

/**
 * Messenger-style floating chat in the student, counselor and admin
 * dashboards. It has no messaging of its own: the list, threads, sending,
 * polling and read marks all go through the same routes as the Live Chat
 * pages, so both always show the same messages and the same unread count.
 *
 * The server decides who gets it (shared prop `floatingChat`: null when an
 * admin switched it off or the user has no chat). Staff see their
 * conversations; a student goes straight to the thread with their counselor.
 */
type Row = {
    id: number;
    name: string;
    kind: string;
    kind_label: string;
    preview: string | null;
    mine: boolean;
    last_message_at: string | null;
    unread_count: number;
    urls: {
        thread: string;
        messages: string;
        send: string;
        typing: string;
        open: string;
    };
};

type Opened = {
    thread: PortalThread;
    composer: ChatComposerLimits;
    can_reply: boolean;
    name: string;
};

const SUMMARY_MS = 15000;
const STORAGE_KEY = 'rtl-floating-chat';

const page = usePage();
const config = computed(() => page.props.floatingChat);
const isStudent = computed(() => config.value?.mode === 'student');
const me = computed(() => page.props.auth.user?.name ?? 'You');

// The dedicated Live Chat pages show the same conversations: no second copy on them.
const onChatPage = computed(() =>
    /^\/(?:(?:admin|counselor)\/chat(?:\/(?:\d+|offline-messages|student-messages|website-chats))?|portal\/chat)\/?(?:\?.*)?$/.test(
        page.url,
    ),
);
const visible = computed(() => !!config.value && !onChatPage.value);

const open = ref(false);
const unread = ref(config.value?.unread ?? 0);
const rows = ref<Row[]>([]);
const loadedList = ref(false);
const loadingList = ref(false);
const failed = ref(false);
const search = ref('');
const current = ref<Row | null>(null);
const opened = ref<Opened | null>(null);
const loadingThread = ref(false);
const panel = ref<HTMLElement | null>(null);
const button = ref<HTMLButtonElement | null>(null);
let timer: ReturnType<typeof setInterval> | undefined;

const badge = computed(() =>
    unread.value > 99 ? '99+' : String(unread.value),
);
// Tawk.to's own bubble sits bottom-right in the student portal: stack above it.
const lifted = computed(() => page.props.chat !== null);

// Where the admin put the button (Live Chat → Chat widget); the panel follows it.
const side = computed(() => config.value?.position.side ?? 'right');
const buttonY = computed(
    () => (config.value?.position.y ?? 36) + (lifted.value ? 76 : 0),
);
const spacing = computed(() => ({
    '--fc-x': `${config.value?.position.x ?? 12}px`,
    '--fc-y': `${buttonY.value}px`,
    '--fc-panel-y': `${buttonY.value + 68}px`,
}));

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();

    return q === ''
        ? rows.value
        : rows.value.filter(
              (r) =>
                  r.name.toLowerCase().includes(q) ||
                  (r.preview ?? '').toLowerCase().includes(q),
          );
});

async function getJson<T>(url: string): Promise<T> {
    const response = await fetch(url, {
        headers: headers(),
        credentials: 'same-origin',
    });

    if (!response.ok) {
        throw new Error(String(response.status));
    }

    return (await response.json()) as T;
}

/** The badge (and, for staff, the list) from the server: same counts as the Live Chat pages. */
async function refreshSummary(): Promise<void> {
    if (!config.value || document.visibilityState === 'hidden') {
        return;
    }

    try {
        const data = await getJson<{ unread: number; conversations?: Row[] }>(
            config.value.urls.summary,
        );
        unread.value = data.unread;

        if (data.conversations) {
            rows.value = data.conversations;
            loadedList.value = true;
        }

        failed.value = false;
    } catch {
        // A missed poll is harmless; the next one retries.
    }
}

async function loadList(): Promise<void> {
    loadingList.value = true;
    failed.value = false;

    try {
        await refreshSummary();
        failed.value = !loadedList.value;
    } finally {
        loadingList.value = false;
    }
}

/** Reading a conversation also clears its bell notification on the server; show that now. */
function syncBell(): void {
    router.reload({ only: ['notifications'] });
}

async function openRow(row: Row): Promise<void> {
    current.value = row;
    opened.value = null;
    loadingThread.value = true;
    remember();

    try {
        opened.value = await getJson<Opened>(row.urls.thread);
        // Opening marks it read on the server; show that straight away.
        unread.value = Math.max(0, unread.value - row.unread_count);
        row.unread_count = 0;
        void refreshSummary();
        syncBell();
    } catch {
        failed.value = true;
    } finally {
        loadingThread.value = false;
    }
}

async function openOwnThread(): Promise<void> {
    if (!config.value) {
        return;
    }

    const urls = config.value.urls;
    current.value = {
        id: 0,
        name: 'Your counselor',
        kind: 'portal',
        kind_label: 'Student messages',
        preview: null,
        mine: false,
        last_message_at: null,
        unread_count: unread.value,
        urls: {
            thread: urls.thread,
            messages: urls.messages,
            send: urls.send,
            typing: '',
            open: urls.open,
        },
    };
    loadingThread.value = true;
    failed.value = false;

    try {
        opened.value = await getJson<Opened>(urls.thread);
        current.value.name = opened.value.name;
        unread.value = 0;
        void refreshSummary();
        syncBell();
    } catch {
        failed.value = true;
    } finally {
        loadingThread.value = false;
    }
}

function back(): void {
    current.value = null;
    opened.value = null;
    remember();
    void refreshSummary();
}

function remember(): void {
    try {
        localStorage.setItem(
            STORAGE_KEY,
            JSON.stringify({
                open: open.value,
                conversation: current.value?.id ?? null,
            }),
        );
    } catch {
        // Storage unavailable: the panel just starts closed next time.
    }
}

async function show(): Promise<void> {
    open.value = true;
    remember();

    if (isStudent.value) {
        if (!opened.value) {
            await openOwnThread();
        }
    } else if (!current.value) {
        await loadList();
    }

    await nextTick();
    panel.value?.focus();
}

function hide(): void {
    open.value = false;
    remember();
    button.value?.focus();
}

function toggle(): void {
    if (open.value) {
        hide();
    } else {
        void show();
    }
}

function onKey(event: KeyboardEvent): void {
    if (event.key === 'Escape' && open.value) {
        hide();
    }
}

function onVisibility(): void {
    if (document.visibilityState === 'visible') {
        void refreshSummary();
    }
}

onMounted(() => {
    timer = setInterval(() => void refreshSummary(), SUMMARY_MS);
    document.addEventListener('keydown', onKey);
    document.addEventListener('visibilitychange', onVisibility);

    // Come back as the user left it, after a refresh or a full page load.
    try {
        const saved = JSON.parse(
            localStorage.getItem(STORAGE_KEY) ?? 'null',
        ) as {
            open: boolean;
            conversation: number | null;
        } | null;

        if (saved?.open && visible.value) {
            void show().then(async () => {
                const row = rows.value.find((r) => r.id === saved.conversation);

                if (row && !isStudent.value) {
                    await openRow(row);
                }
            });
        }
    } catch {
        // Unreadable saved state: start closed.
    }
});

onBeforeUnmount(() => {
    clearInterval(timer);
    document.removeEventListener('keydown', onKey);
    document.removeEventListener('visibilitychange', onVisibility);
});

// Server-rendered number after each page visit (and when an admin changes the setting).
watch(
    () => config.value?.unread,
    (value) => {
        if (value !== undefined) {
            unread.value = value;
        }
    },
);

// Switched off, or the user moved to a Live Chat page: close quietly.
watch(visible, (value) => {
    if (!value) {
        open.value = false;
        current.value = null;
        opened.value = null;
    }
});

const initials = (name: string) =>
    name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w[0]?.toUpperCase())
        .join('') || '?';

const tones = [
    'bg-primary/15 text-primary',
    'bg-success-soft text-success',
    'bg-warning-soft text-warning',
    'bg-muted text-foreground',
];
const tone = (id: number) => tones[id % tones.length];
</script>

<template>
    <div v-if="visible">
        <!-- Panel -->
        <Transition name="fchat">
            <section
                v-if="open"
                id="floating-chat"
                ref="panel"
                role="dialog"
                aria-modal="false"
                aria-label="Chat"
                tabindex="-1"
                class="fixed z-40 flex flex-col overflow-hidden bg-card text-card-foreground shadow-2xl outline-none max-sm:inset-0 sm:bottom-[var(--fc-panel-y)] sm:h-[min(580px,calc(100vh-var(--fc-panel-y)-16px))] sm:w-[380px] sm:rounded-2xl sm:border"
                :class="
                    side === 'left'
                        ? 'sm:left-[var(--fc-x)]'
                        : 'sm:right-[var(--fc-x)]'
                "
                :style="spacing"
            >
                <header
                    class="flex items-center gap-2 border-b bg-card px-3 py-2.5"
                >
                    <button
                        v-if="current && !isStudent"
                        type="button"
                        class="grid size-9 place-items-center rounded-full text-muted-foreground hover:bg-accent hover:text-foreground"
                        aria-label="Back to conversations"
                        @click="back"
                    >
                        <AppIcon name="arrow_back" :size="20" />
                    </button>

                    <span
                        v-if="current"
                        class="grid size-9 shrink-0 place-items-center rounded-full text-[12px] font-bold"
                        :class="
                            isStudent
                                ? 'bg-primary/15 text-primary'
                                : tone(current.id)
                        "
                        aria-hidden="true"
                    >
                        <AppIcon
                            v-if="isStudent"
                            name="support_agent"
                            :size="20"
                        />
                        <template v-else>{{ initials(current.name) }}</template>
                    </span>

                    <div class="min-w-0 flex-1 px-1">
                        <p
                            class="truncate font-display text-[14px] leading-tight font-bold"
                        >
                            {{ current ? current.name : 'Chats' }}
                        </p>
                        <p
                            v-if="current"
                            class="truncate text-[11px] text-muted-foreground"
                        >
                            {{ current.kind_label }}
                        </p>
                    </div>

                    <a
                        v-if="current?.urls.open || config?.urls.open"
                        :href="current?.urls.open ?? config?.urls.open"
                        class="grid size-9 place-items-center rounded-full text-muted-foreground hover:bg-accent hover:text-foreground"
                        title="Open the full chat page"
                        aria-label="Open the full chat page"
                    >
                        <AppIcon name="open_in_full" :size="18" />
                    </a>
                    <button
                        type="button"
                        class="grid size-9 place-items-center rounded-full text-muted-foreground hover:bg-accent hover:text-foreground"
                        aria-label="Close chat"
                        @click="hide"
                    >
                        <AppIcon name="close" :size="20" />
                    </button>
                </header>

                <!-- Conversation (staff and student) -->
                <div
                    v-if="current"
                    class="flex min-h-0 flex-1 flex-col px-3 pt-1 pb-3"
                >
                    <p
                        v-if="loadingThread"
                        class="m-auto text-sm text-muted-foreground"
                    >
                        Loading…
                    </p>
                    <div
                        v-else-if="!opened"
                        class="m-auto text-center text-sm text-muted-foreground"
                    >
                        <p>This conversation could not load.</p>
                        <button
                            type="button"
                            class="mt-2 font-semibold text-primary underline"
                            @click="
                                isStudent ? openOwnThread() : openRow(current)
                            "
                        >
                            Try again
                        </button>
                    </div>
                    <MessageThread
                        v-else
                        :key="`${current.id}`"
                        :thread="opened.thread"
                        :messages-url="current.urls.messages"
                        :send-url="current.urls.send"
                        :typing-url="
                            isStudent ? undefined : current.urls.typing
                        "
                        :perspective="isStudent ? 'student' : 'staff'"
                        :sender-name="me"
                        :composer="opened.composer"
                        :can-reply="opened.can_reply"
                        compact
                        :empty-text="
                            isStudent
                                ? 'No messages yet. Ask your counselor anything about your visa, admission, payments or documents.'
                                : 'No messages yet.'
                        "
                        placeholder="Aa"
                    />
                </div>

                <!-- Conversation list (staff) -->
                <div v-else class="flex min-h-0 flex-1 flex-col">
                    <div class="px-3 pt-3 pb-2">
                        <label class="relative block">
                            <span class="sr-only">Search conversations</span>
                            <AppIcon
                                name="search"
                                :size="18"
                                class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted-foreground"
                            />
                            <input
                                v-model="search"
                                type="search"
                                placeholder="Search chats"
                                class="h-9 w-full rounded-full bg-muted pr-3 pl-9 text-[13px] outline-none placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-primary/40"
                            />
                        </label>
                    </div>

                    <p
                        v-if="loadingList && !loadedList"
                        class="m-auto text-sm text-muted-foreground"
                    >
                        Loading…
                    </p>
                    <div
                        v-else-if="failed"
                        class="m-auto text-center text-sm text-muted-foreground"
                    >
                        <p>Chats could not load.</p>
                        <button
                            type="button"
                            class="mt-2 font-semibold text-primary underline"
                            @click="loadList"
                        >
                            Try again
                        </button>
                    </div>
                    <p
                        v-else-if="!filtered.length"
                        class="m-auto max-w-[240px] px-4 text-center text-[13px] text-muted-foreground"
                    >
                        {{
                            search
                                ? 'No chats match your search.'
                                : 'No conversations yet. Student and website messages will appear here.'
                        }}
                    </p>
                    <ul
                        v-else
                        class="min-h-0 flex-1 overflow-y-auto px-1.5 pb-2"
                    >
                        <li v-for="r in filtered" :key="r.id">
                            <button
                                type="button"
                                class="flex w-full items-center gap-3 rounded-xl px-2.5 py-2 text-left hover:bg-accent focus-visible:bg-accent focus-visible:outline-none"
                                @click="openRow(r)"
                            >
                                <span
                                    class="grid size-11 shrink-0 place-items-center rounded-full text-[13px] font-bold"
                                    :class="tone(r.id)"
                                    aria-hidden="true"
                                    >{{ initials(r.name) }}</span
                                >
                                <span class="min-w-0 flex-1">
                                    <span
                                        class="flex items-baseline justify-between gap-2"
                                    >
                                        <span
                                            class="truncate text-[14px]"
                                            :class="
                                                r.unread_count
                                                    ? 'font-bold'
                                                    : 'font-semibold'
                                            "
                                            >{{ r.name }}</span
                                        >
                                        <span
                                            class="shrink-0 text-[11px] text-muted-foreground"
                                            >{{
                                                relativeTime(r.last_message_at)
                                            }}</span
                                        >
                                    </span>
                                    <span
                                        class="flex items-center justify-between gap-2"
                                    >
                                        <span
                                            class="truncate text-[12.5px]"
                                            :class="
                                                r.unread_count
                                                    ? 'font-semibold text-foreground'
                                                    : 'text-muted-foreground'
                                            "
                                            >{{ r.mine ? 'You: ' : ''
                                            }}{{
                                                r.preview ?? r.kind_label
                                            }}</span
                                        >
                                        <span
                                            v-if="r.unread_count"
                                            class="grid h-[18px] min-w-[18px] shrink-0 place-items-center rounded-full bg-primary px-1 text-[10px] font-bold text-primary-foreground"
                                            :aria-label="`${r.unread_count} unread`"
                                            >{{
                                                r.unread_count > 99
                                                    ? '99+'
                                                    : r.unread_count
                                            }}</span
                                        >
                                    </span>
                                </span>
                            </button>
                        </li>
                    </ul>
                </div>
            </section>
        </Transition>

        <!-- Button -->
        <button
            ref="button"
            type="button"
            class="fchat-button fixed bottom-[var(--fc-y)] z-40 grid size-[58px] place-items-center rounded-full bg-primary text-primary-foreground shadow-[0_10px_28px_rgba(0,0,0,0.25)] transition duration-200 hover:scale-105 hover:shadow-[0_14px_34px_rgba(0,0,0,0.3)] focus-visible:ring-4 focus-visible:ring-primary/30 focus-visible:outline-none active:scale-95"
            :class="[
                side === 'left' ? 'left-[var(--fc-x)]' : 'right-[var(--fc-x)]',
                open ? 'max-sm:hidden' : '',
            ]"
            :style="spacing"
            :aria-expanded="open"
            aria-controls="floating-chat"
            :aria-label="
                open
                    ? 'Close chat'
                    : unread
                      ? `Open chat, ${unread} unread`
                      : 'Open chat'
            "
            @click="toggle"
        >
            <AppIcon :name="open ? 'close' : 'chat'" :size="28" filled />
            <Transition name="fchat-badge">
                <span
                    v-if="unread && !open"
                    :key="unread"
                    class="absolute -top-1 -right-1 grid h-[22px] min-w-[22px] place-items-center rounded-full border-2 border-background bg-danger px-1 text-[11px] leading-none font-bold text-white"
                    aria-hidden="true"
                    >{{ badge }}</span
                >
            </Transition>
        </button>
    </div>
</template>

<style scoped>
.fchat-enter-active,
.fchat-leave-active {
    transition:
        opacity 0.18s ease,
        transform 0.2s ease;
    transform-origin: bottom right;
}

.fchat-enter-from,
.fchat-leave-to {
    opacity: 0;
    transform: translateY(12px) scale(0.96);
}

.fchat-badge-enter-active {
    animation: fchat-pop 0.3s ease;
}

@keyframes fchat-pop {
    0% {
        transform: scale(0.4);
    }
    60% {
        transform: scale(1.25);
    }
    100% {
        transform: scale(1);
    }
}

@media (prefers-reduced-motion: reduce) {
    .fchat-enter-active,
    .fchat-leave-active,
    .fchat-badge-enter-active {
        transition: none;
        animation: none;
    }
}
</style>
