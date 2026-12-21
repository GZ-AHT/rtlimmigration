<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';

const STORAGE_KEY = 'rtl_home_flight_seen';

const visible = ref(false);
const flying = ref(false);
const completed = ref(false);
const fading = ref(false);

let timers: number[] = [];

function clearTimers(): void {
    timers.forEach((id) => window.clearTimeout(id));
    timers = [];
}

function dismiss(): void {
    clearTimers();
    fading.value = true;
    timers.push(
        window.setTimeout(() => {
            visible.value = false;
        }, 450),
    );
}

onMounted(() => {
    const reduced = window.matchMedia(
        '(prefers-reduced-motion: reduce)',
    ).matches;

    if (reduced) {
        return;
    }

    try {
        if (window.sessionStorage.getItem(STORAGE_KEY) === '1') {
            return;
        }
        window.sessionStorage.setItem(STORAGE_KEY, '1');
    } catch {
        // Ignore storage errors in restricted browsing modes.
    }

    visible.value = true;

    window.requestAnimationFrame(() => {
        window.requestAnimationFrame(() => {
            flying.value = true;
        });
    });

    timers.push(
        window.setTimeout(() => {
            completed.value = true;
        }, 1250),
    );

    timers.push(
        window.setTimeout(() => {
            dismiss();
        }, 1650),
    );
});

onBeforeUnmount(clearTimers);
</script>

<template>
    <div
        v-if="visible"
        class="fixed inset-0 z-[100] flex flex-col items-center justify-center overflow-hidden bg-site-ink px-6 text-white transition-opacity duration-500"
        :class="fading ? 'pointer-events-none opacity-0' : 'opacity-100'"
        role="status"
        aria-live="polite"
        aria-label="Loading homepage"
    >
        <!-- Ambient glow -->
        <div
            class="pointer-events-none absolute size-[420px] rounded-full bg-site-red/15 blur-[110px]"
            aria-hidden="true"
        />

        <div class="relative flex w-full max-w-[380px] flex-col items-center">
            <!-- Curved flight path + airplane (360x120 matches SVG viewBox 1:1) -->
            <div class="relative h-[120px] w-[360px] max-sm:scale-90">
                <svg
                    viewBox="0 0 360 120"
                    class="size-full overflow-visible"
                    aria-hidden="true"
                >
                    <!-- Faint guide arc -->
                    <path
                        d="M 28 92 Q 180 8 332 92"
                        fill="none"
                        stroke="rgba(255,255,255,0.12)"
                        stroke-width="2"
                        stroke-dasharray="5 6"
                    />
                    <!-- Active flight trail -->
                    <path
                        d="M 28 92 Q 180 8 332 92"
                        fill="none"
                        stroke="#d71920"
                        stroke-width="2.5"
                        stroke-linecap="round"
                        class="flight-trail"
                        :class="{ 'is-flying': flying }"
                    />
                    <!-- Departure dot -->
                    <circle cx="28" cy="92" r="5" fill="#ffffff" />
                    <circle
                        cx="28"
                        cy="92"
                        r="10"
                        fill="rgba(255,255,255,0.18)"
                    />
                    <!-- Destination pin -->
                    <circle
                        cx="332"
                        cy="92"
                        r="6"
                        class="transition-colors duration-300"
                        :fill="completed ? '#22c55e' : '#d71920'"
                    />
                    <circle
                        cx="332"
                        cy="92"
                        r="12"
                        class="transition-all duration-300"
                        :fill="
                            completed
                                ? 'rgba(34,197,94,0.25)'
                                : 'rgba(215,25,32,0.22)'
                        "
                    />
                </svg>

                <!-- Flying airplane following the exact curve -->
                <div
                    class="flight-plane pointer-events-none absolute top-0 left-0 size-9 text-white drop-shadow-[0_6px_14px_rgba(215,25,32,0.55)]"
                    :class="{ 'is-flying': flying }"
                    aria-hidden="true"
                >
                    <svg viewBox="0 0 24 24" class="size-full fill-current">
                        <path
                            d="M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5Z"
                        />
                    </svg>
                </div>
            </div>

            <!-- Brand & status -->
            <p
                class="mt-2 text-[11px] font-bold tracking-[0.26em] text-site-coral uppercase"
            >
                RTL Immigration
            </p>
            <p
                class="mt-2 text-[18px] font-semibold tracking-tight text-white transition-all duration-300"
            >
                {{
                    completed
                        ? 'Cleared for takeoff'
                        : 'Preparing your global journey…'
                }}
            </p>

            <!-- Progress bar -->
            <div
                class="mt-5 h-1 w-48 overflow-hidden rounded-full bg-white/10"
                aria-hidden="true"
            >
                <div
                    class="h-full rounded-full bg-gradient-to-r from-site-red to-site-coral transition-all duration-[1250ms] ease-out"
                    :class="flying ? 'w-full' : 'w-0'"
                />
            </div>

            <button
                type="button"
                class="mt-6 text-[12px] font-medium text-white/50 transition-colors hover:text-white/90"
                @click="dismiss"
            >
                Skip
            </button>
        </div>
    </div>
</template>

<style scoped>
.flight-trail {
    stroke-dasharray: 340;
    stroke-dashoffset: 340;
    transition: stroke-dashoffset 1.25s cubic-bezier(0.22, 1, 0.36, 1);
}

.flight-trail.is-flying {
    stroke-dashoffset: 0;
}

.flight-plane {
    offset-path: path('M 28 92 Q 180 8 332 92');
    offset-distance: 0%;
    offset-rotate: auto 90deg;
    transition: offset-distance 1.25s cubic-bezier(0.22, 1, 0.36, 1);
}

.flight-plane.is-flying {
    offset-distance: 100%;
}
</style>
