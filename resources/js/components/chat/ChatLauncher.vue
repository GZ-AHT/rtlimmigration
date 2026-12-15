<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';
import GuestChatPanel from '@/components/chat/GuestChatPanel.vue';
import type { GuestChatState } from '@/components/chat/GuestChatPanel.vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import { guestChatRequests } from '@/composables/useGuestChat';
import { headers } from '@/composables/useMessageThread';
import { useSite } from '@/composables/useSite';
import { widget } from '@/routes/chat/guest';

/**
 * Floating Live Chat launcher on every public website page (REQ §11 F).
 * Supports three admin-configured launcher styles under Site settings → Theme:
 * - 'popup': shows an open greeting card above the icon (dismissible to icon)
 * - 'icon': compact floating circle icon only
 * - 'expanded': expanded pill button ("Live chat")
 */
const page = usePage();
const { text } = useSite();

const enabled = computed(
    () => page.props.guestChat === true && !page.url.startsWith('/chat'),
);

const mode = computed(() => text('theme', 'chat_launcher_mode') || 'popup');
const greetingTitle = computed(
    () => text('theme', 'chat_greeting_title') || 'Hi there! 👋',
);
const greetingMessage = computed(
    () =>
        text('theme', 'chat_greeting_message') ||
        "We're here to help you with your study abroad and visa journey.",
);
const greetingButton = computed(
    () => text('theme', 'chat_greeting_button') || 'Start Chat',
);
const mobileSide = computed(() => text('theme', 'mobile_contact') === 'side');

const STORAGE_KEY = 'rtl-chat-open';
const DISMISS_KEY = 'rtl-chat-greeting-dismissed';
const mounted = ref(false);
const dismissed = ref(false);
const open = ref(false);
const state = ref<GuestChatState | null>(null);
const loading = ref(false);
const failed = ref(false);
const panel = ref<HTMLElement | null>(null);
const button = ref<HTMLButtonElement | null>(null);

const showGreeting = computed(
    () =>
        mounted.value &&
        enabled.value &&
        mode.value === 'popup' &&
        !open.value &&
        !dismissed.value,
);

const compactIcon = computed(() => mode.value !== 'expanded');

async function load(): Promise<void> {
    loading.value = true;
    failed.value = false;

    try {
        const response = await fetch(widget.url(), {
            headers: headers(),
            credentials: 'same-origin',
        });

        if (!response.ok) {
            throw new Error(String(response.status));
        }

        state.value = (await response.json()) as GuestChatState;
    } catch {
        failed.value = true;
    } finally {
        loading.value = false;
    }
}

function remember(key: string, value: boolean): void {
    try {
        sessionStorage.setItem(key, value ? '1' : '0');
    } catch {
        // Private mode: ignore storage errors.
    }
}

function dismissGreeting(): void {
    dismissed.value = true;
    remember(DISMISS_KEY, true);
}

async function toggle(): Promise<void> {
    open.value = !open.value;
    remember(STORAGE_KEY, open.value);

    if (open.value) {
        dismissGreeting();

        if (!state.value) {
            await load();
        }

        await nextTick();
        panel.value?.focus();
    } else {
        button.value?.focus();
    }
}

function startFromGreeting(): void {
    dismissGreeting();

    if (!open.value) {
        void toggle();
    }
}

function close(): void {
    if (open.value) {
        void toggle();
    }
}

function onKey(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        close();
    }
}

onMounted(() => {
    document.addEventListener('keydown', onKey);
    mounted.value = true;

    try {
        dismissed.value = sessionStorage.getItem(DISMISS_KEY) === '1';

        // Keep an ongoing conversation open while the visitor browses pages.
        if (enabled.value && sessionStorage.getItem(STORAGE_KEY) === '1') {
            void toggle();
        }
    } catch {
        // Storage unavailable: start closed.
    }
});

onBeforeUnmount(() => document.removeEventListener('keydown', onKey));

// Asked to open from elsewhere (the phone action bar).
watch(guestChatRequests, () => {
    if (enabled.value && !open.value) {
        void toggle();
    }
});

// Switched off by an admin, or moved to the /chat page: close quietly.
watch(enabled, (value) => {
    if (!value) {
        open.value = false;
    }
});
</script>

<template>
    <!-- Placed by SiteLaunchers beside WhatsApp at the bottom right. -->
    <div v-if="enabled" class="relative">
        <!-- Open greeting message popup (mode === 'popup') -->
        <Transition
            enter-active-class="transition duration-200 ease-out motion-reduce:transition-none"
            enter-from-class="translate-y-2 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transition duration-150 ease-in motion-reduce:transition-none"
            leave-from-class="translate-y-0 opacity-100"
            leave-to-class="translate-y-2 opacity-0"
        >
            <div
                v-if="showGreeting"
                role="region"
                aria-label="Live chat greeting"
                class="w-[min(300px,calc(100vw-2rem))] rounded-[18px] border border-site-line bg-white p-5 shadow-[0_18px_42px_rgba(15,23,42,0.16)] sm:absolute sm:right-0 sm:bottom-[68px]"
                :class="
                    mobileSide
                        ? 'max-sm:fixed max-sm:right-16 max-sm:bottom-[calc(1rem+env(safe-area-inset-bottom))] max-sm:z-40'
                        : 'max-sm:fixed max-sm:right-3 max-sm:bottom-[calc(5.25rem+env(safe-area-inset-bottom))] max-sm:z-40'
                "
            >
                <button
                    type="button"
                    class="absolute -top-2.5 -right-2.5 grid size-7 cursor-pointer place-items-center rounded-full border border-site-line bg-white text-site-muted shadow-sm transition-colors hover:border-site-red hover:text-site-red focus-visible:ring-2 focus-visible:ring-site-red/40 focus-visible:outline-none"
                    aria-label="Close chat greeting"
                    @click="dismissGreeting"
                >
                    <AppIcon name="close" :size="15" />
                </button>
                <p
                    class="text-[17px] leading-snug font-bold text-site-ink sm:text-[18px]"
                >
                    {{ greetingTitle }}
                </p>
                <p
                    v-if="greetingMessage"
                    class="mt-2 text-[13px] leading-[1.55] text-site-muted"
                >
                    {{ greetingMessage }}
                </p>
                <button
                    type="button"
                    class="mt-4 inline-flex h-10 cursor-pointer items-center justify-center gap-2 rounded-[10px] bg-site-red px-4 text-[13px] font-semibold text-white transition-colors hover:bg-site-red-dark focus-visible:ring-4 focus-visible:ring-site-red/30 focus-visible:outline-none"
                    @click="startFromGreeting"
                >
                    {{ greetingButton }}
                </button>
            </div>
        </Transition>

        <!-- Full chat window -->
        <div
            v-show="open"
            id="chat-popup"
            ref="panel"
            role="dialog"
            aria-modal="false"
            aria-labelledby="chat-popup-heading"
            tabindex="-1"
            class="fixed inset-0 z-50 flex flex-col bg-white outline-none sm:absolute sm:inset-auto sm:right-[calc(100%+14px)] sm:bottom-0 sm:max-h-[min(620px,calc(100vh-176px))] sm:w-[380px] sm:rounded-[18px] sm:border sm:border-site-line sm:shadow-2xl"
        >
            <div
                class="flex items-center justify-between gap-3 bg-site-red px-4 py-3 text-white sm:rounded-t-[18px]"
            >
                <span class="flex items-center gap-2 text-sm font-semibold">
                    <AppIcon name="forum" :size="20" /> Chat with us
                </span>
                <button
                    type="button"
                    class="grid size-9 place-items-center rounded-full hover:bg-white/15"
                    aria-label="Close chat"
                    @click="close"
                >
                    <AppIcon name="close" :size="20" />
                </button>
            </div>

            <div class="flex min-h-0 flex-1 flex-col overflow-y-auto px-4 py-4">
                <p
                    v-if="loading && !state"
                    class="py-10 text-center text-sm text-site-muted"
                >
                    Loading…
                </p>
                <div
                    v-else-if="failed && !state"
                    class="py-10 text-center text-sm text-site-muted"
                >
                    <p>The chat could not load.</p>
                    <button
                        type="button"
                        class="mt-3 font-semibold text-site-red underline"
                        @click="load"
                    >
                        Try again
                    </button>
                </div>
                <!-- Unmounted while closed, so the thread stops polling. -->
                <GuestChatPanel
                    v-else-if="state && open"
                    :key="state.thread ? 'thread' : 'start'"
                    v-bind="state"
                    compact
                    @started="load"
                />
            </div>
        </div>

        <!-- Launcher button: compact circle ('icon' / 'popup') or expanded pill ('expanded') -->
        <button
            ref="button"
            type="button"
            :class="[
                open
                    ? 'hidden sm:flex sm:items-center sm:justify-center'
                    : 'max-sm:hidden',
                compactIcon
                    ? 'flex size-[54px] cursor-pointer items-center justify-center rounded-full bg-site-red text-white shadow-[0_12px_30px_rgba(215,25,32,0.34)] transition-transform hover:scale-105 focus-visible:ring-4 focus-visible:ring-site-red/30 focus-visible:outline-none active:scale-95'
                    : 'flex h-[52px] cursor-pointer items-center gap-3 rounded-full border border-site-tab-line bg-white pr-5 pl-[17px] text-[14px] leading-5 font-semibold text-site-ink shadow-[0_12px_30px_rgba(0,0,0,0.12)] transition-transform hover:scale-[1.03] focus-visible:ring-4 focus-visible:ring-site-red/30 focus-visible:outline-none sm:w-[178px]',
            ]"
            :aria-expanded="open"
            aria-controls="chat-popup"
            :aria-label="open ? 'Close chat' : 'Live chat'"
            @click="toggle"
        >
            <template v-if="compactIcon">
                <AppIcon :name="open ? 'close' : 'forum'" :size="24" />
            </template>
            <template v-else>
                <span class="grid size-6 shrink-0 place-items-center">
                    <AppIcon v-if="open" name="close" :size="22" />
                    <img
                        v-else
                        src="/images/site/icon-chat.svg"
                        alt=""
                        width="18.73"
                        height="19.39"
                    />
                </span>
                <span class="hidden sm:inline">{{
                    open ? 'Close chat' : 'Live chat'
                }}</span>
            </template>
        </button>
    </div>
</template>
