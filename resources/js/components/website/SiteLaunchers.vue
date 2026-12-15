<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ChatLauncher from '@/components/chat/ChatLauncher.vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import BackToTop from '@/components/website/BackToTop.vue';
import { openConsultationBooking } from '@/composables/useConsultationBooking';
import { openGuestChat } from '@/composables/useGuestChat';
import { useSite } from '@/composables/useSite';

/**
 * Figma "WhatsApp and live chat" (node 12:47): two pill buttons, fixed at
 * the bottom right of every website page. WhatsApp shows when a number is
 * set in Site settings; live chat when website chat is switched on.
 */
const { whatsappUrl, text, flag } = useSite();
const page = usePage();

// Admins show or hide each button at Site settings → Theme.
const whatsapp = computed(() =>
    flag('theme', 'show_whatsapp', true) ? whatsappUrl.value : null,
);
const book = computed(() => flag('theme', 'show_book', true));
const chat = computed(() => flag('theme', 'show_chat', true));
// Same rule as the chat panel: switched on by an admin, and not on /chat itself.
const chatAvailable = computed(
    () =>
        chat.value &&
        page.props.guestChat === true &&
        !page.url.startsWith('/chat'),
);

// Phones use the design chosen at Site settings → Theme.
const side = computed(() => text('theme', 'mobile_contact') === 'side');

const ACTION =
    'flex min-h-14 min-w-0 flex-col items-center justify-center gap-0.5 rounded-2xl px-1 py-1 transition-[transform,background-color] duration-300 active:scale-95 focus-visible:ring-2 focus-visible:ring-site-red/40 focus-visible:outline-none motion-reduce:transition-none';
const PLAIN = 'text-site-ink hover:bg-site-red/10 active:bg-site-red/10';
const ICON = 'grid size-7 place-items-center';
const LABEL =
    'max-w-full truncate text-[11px] leading-[14px] font-semibold tracking-[-0.01em]';
const ROUND =
    'pointer-events-auto grid size-12 place-items-center rounded-full shadow-[0_8px_22px_rgba(15,23,42,0.18)] transition-transform duration-300 active:scale-90 focus-visible:ring-4 focus-visible:ring-site-red/30 focus-visible:outline-none motion-reduce:transition-none';
const ROUND_LIGHT = 'border border-site-red/20 bg-white text-site-red';
const phone = computed(() =>
    flag('theme', 'show_call', true)
        ? text('general', 'phone').replace(/\s/g, '')
        : '',
);
// With every button switched off, phones get no empty bar.
const any = computed(
    () =>
        !!phone.value || !!whatsapp.value || book.value || chatAvailable.value,
);
</script>

<template>
    <!-- On phones this column holds only "back to top", above the bottom bar. -->
    <div
        class="pointer-events-none fixed right-4 bottom-4 z-40 flex flex-col items-end gap-3 sm:right-6 sm:bottom-6"
        :class="
            any &&
            !side &&
            'max-sm:bottom-[calc(6.25rem+env(safe-area-inset-bottom))]'
        "
    >
        <!-- With buttons on the right, phones get it at the top of that stack instead. -->
        <BackToTop :class="side && any && 'max-sm:hidden'" />
        <div class="flex items-end gap-3">
            <a
                v-if="whatsapp"
                :href="whatsapp"
                target="_blank"
                rel="noopener noreferrer"
                class="pointer-events-auto flex size-12 items-center justify-center gap-3 rounded-full border border-[#25d366] bg-[#25d366] shadow-[0_12px_30px_rgba(0,0,0,0.12)] transition-transform hover:scale-105 active:scale-95 max-sm:hidden sm:h-13 sm:w-[178px] sm:justify-start sm:px-4"
                aria-label="Chat on WhatsApp (opens WhatsApp)"
            >
                <span class="grid size-6 shrink-0 place-items-center">
                    <img
                        src="/images/site/whatsapp.svg"
                        alt=""
                        width="24"
                        height="24"
                    />
                </span>
                <span class="hidden font-semibold text-white sm:inline"
                    >WhatsApp</span
                >
            </a>
            <ChatLauncher v-if="chat" class="pointer-events-auto" />
        </div>
    </div>

    <!-- Phones only: the quickest ways to reach an adviser, one tap each. -->
    <!-- Design 1: floating buttons stacked on the right. -->
    <nav
        v-if="side && any"
        aria-label="Quick contact"
        class="pointer-events-none fixed right-3 bottom-[calc(1rem+env(safe-area-inset-bottom))] z-30 flex flex-col items-center gap-2.5 sm:hidden"
    >
        <BackToTop />
        <a
            v-if="phone"
            :href="`tel:${phone}`"
            :class="[ROUND, ROUND_LIGHT]"
            aria-label="Call us"
        >
            <AppIcon name="call" :size="22" />
        </a>
        <a
            v-if="whatsapp"
            :href="whatsapp"
            target="_blank"
            rel="noopener noreferrer"
            :class="[ROUND, 'bg-[#25d366]']"
            aria-label="Chat on WhatsApp (opens WhatsApp)"
        >
            <img
                src="/images/site/whatsapp.svg"
                alt=""
                width="26"
                height="26"
            />
        </a>
        <button
            v-if="book"
            type="button"
            :class="[ROUND, 'bg-site-red text-white']"
            aria-label="Book a consultation"
            aria-haspopup="dialog"
            @click="openConsultationBooking"
        >
            <AppIcon name="event_available" :size="22" />
        </button>
        <button
            v-if="chatAvailable"
            type="button"
            :class="[ROUND, ROUND_LIGHT]"
            aria-label="Open live chat"
            aria-controls="chat-popup"
            @click="openGuestChat"
        >
            <AppIcon name="chat_bubble" :size="22" />
        </button>
    </nav>

    <!-- Design 2 (default): a rounded bar along the bottom. -->
    <nav
        v-else-if="any"
        aria-label="Quick contact"
        class="fixed inset-x-3 bottom-[max(0.75rem,env(safe-area-inset-bottom))] z-30 grid auto-cols-fr grid-flow-col gap-1 rounded-3xl border border-site-red/15 bg-white/90 p-1.5 shadow-[0_10px_30px_rgba(15,23,42,0.14)] backdrop-blur-[20px] sm:hidden"
    >
        <a
            v-if="phone"
            :href="`tel:${phone}`"
            :class="[ACTION, PLAIN]"
            aria-label="Call us"
        >
            <span :class="[ICON, 'text-site-red']">
                <AppIcon name="call" :size="22" />
            </span>
            <span :class="LABEL">Call</span>
        </a>
        <a
            v-if="whatsapp"
            :href="whatsapp"
            target="_blank"
            rel="noopener noreferrer"
            :class="[ACTION, PLAIN]"
            aria-label="Chat on WhatsApp (opens WhatsApp)"
        >
            <span :class="[ICON, 'rounded-full bg-[#25d366]']">
                <img
                    src="/images/site/whatsapp.svg"
                    alt=""
                    width="18"
                    height="18"
                />
            </span>
            <span :class="LABEL">WhatsApp</span>
        </a>
        <button
            v-if="chatAvailable"
            type="button"
            :class="[ACTION, PLAIN]"
            aria-label="Open live chat"
            aria-controls="chat-popup"
            @click="openGuestChat"
        >
            <span :class="[ICON, 'text-site-red']">
                <AppIcon name="chat_bubble" :size="22" />
            </span>
            <span :class="LABEL">Live chat</span>
        </button>
        <button
            v-if="book"
            type="button"
            :class="[ACTION, 'bg-site-red text-white']"
            aria-label="Book a consultation"
            aria-haspopup="dialog"
            @click="openConsultationBooking"
        >
            <span :class="ICON">
                <AppIcon name="event_available" :size="22" />
            </span>
            <span :class="LABEL">Book now</span>
        </button>
    </nav>
</template>
