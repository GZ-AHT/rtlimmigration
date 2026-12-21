<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';

const SLOW_THRESHOLD_MS = 300;
const FLIGHT_DURATION_MS = 1100;
const FADE_DURATION_MS = 450;
const MAX_WAIT_MS = 4000;

const visible = ref(false);
const flying = ref(false);
const completed = ref(false);
const fading = ref(false);

let thresholdTimer: number | null = null;
let completeTimer: number | null = null;
let hideTimer: number | null = null;
let maxWaitTimer: number | null = null;
let removeStartListener: (() => void) | null = null;
let removeFinishListener: (() => void) | null = null;
let shownAt = 0;

function clearTimers(): void {
    if (thresholdTimer !== null) {
        window.clearTimeout(thresholdTimer);
        thresholdTimer = null;
    }

    if (completeTimer !== null) {
        window.clearTimeout(completeTimer);
        completeTimer = null;
    }

    if (hideTimer !== null) {
        window.clearTimeout(hideTimer);
        hideTimer = null;
    }

    if (maxWaitTimer !== null) {
        window.clearTimeout(maxWaitTimer);
        maxWaitTimer = null;
    }
}

function showLoader(): void {
    if (visible.value) {
        return;
    }

    shownAt = Date.now();
    visible.value = true;
    completed.value = false;
    fading.value = false;
    flying.value = false;

    window.requestAnimationFrame(() => {
        window.requestAnimationFrame(() => {
            flying.value = true;
        });
    });

    maxWaitTimer = window.setTimeout(() => {
        finishLoader();
    }, MAX_WAIT_MS);
}

function finishLoader(): void {
    if (thresholdTimer !== null) {
        window.clearTimeout(thresholdTimer);
        thresholdTimer = null;
    }

    if (!visible.value || fading.value) {
        return;
    }

    if (maxWaitTimer !== null) {
        window.clearTimeout(maxWaitTimer);
        maxWaitTimer = null;
    }

    const elapsed = Date.now() - shownAt;
    const remaining = Math.max(0, FLIGHT_DURATION_MS - elapsed);

    completeTimer = window.setTimeout(() => {
        completed.value = true;

        hideTimer = window.setTimeout(() => {
            fading.value = true;
            hideTimer = window.setTimeout(() => {
                visible.value = false;
                flying.value = false;
                completed.value = false;
                fading.value = false;
            }, FADE_DURATION_MS);
        }, 280);
    }, remaining);
}

function onWindowLoad(): void {
    finishLoader();
}

onMounted(() => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    // Show only if initial homepage assets take longer than usual to load.
    if (document.readyState !== 'complete') {
        thresholdTimer = window.setTimeout(() => {
            if (document.readyState !== 'complete') {
                showLoader();
            }
        }, SLOW_THRESHOLD_MS);

        window.addEventListener('load', onWindowLoad, { once: true });
    }

    // Also show if navigating back to the homepage takes longer than usual.
    removeStartListener = router.on('start', (event) => {
        const path = event.detail.visit.url.pathname;

        if (path !== '/') {
            return;
        }

        clearTimers();
        thresholdTimer = window.setTimeout(() => {
            showLoader();
        }, SLOW_THRESHOLD_MS);
    });

    removeFinishListener = router.on('finish', () => {
        finishLoader();
    });
});

onBeforeUnmount(() => {
    clearTimers();
    window.removeEventListener('load', onWindowLoad);
    removeStartListener?.();
    removeFinishListener?.();
});
</script>

<template>
    <div
        v-if="visible"
        class="fixed inset-0 z-[100] flex flex-col items-center justify-center overflow-hidden bg-gradient-to-b from-[#eff5fc] via-[#f7f9fc] to-site-sand px-6 text-site-ink transition-all duration-500 ease-out"
        :class="
            fading
                ? 'pointer-events-none scale-[1.02] opacity-0'
                : 'scale-100 opacity-100'
        "
        role="status"
        aria-live="polite"
        aria-label="Loading homepage"
    >
        <!-- Subtle sky & brand horizon glow -->
        <div
            class="pointer-events-none absolute -top-28 left-1/2 size-[520px] -translate-x-1/2 rounded-full bg-sky-200/45 blur-[110px]"
            aria-hidden="true"
        />
        <div
            class="pointer-events-none absolute -bottom-32 right-1/4 size-[380px] rounded-full bg-site-red/10 blur-[110px]"
            aria-hidden="true"
        />

        <!-- Animated drifting clouds -->
        <div
            class="pointer-events-none absolute inset-0 overflow-hidden"
            aria-hidden="true"
        >
            <svg
                viewBox="0 0 180 70"
                class="cloud-slow absolute top-[14%] left-[6%] w-28 text-white/90 drop-shadow-sm sm:w-40"
            >
                <path
                    fill="currentColor"
                    d="M36 58h108a20 20 0 0 0 3-39.8A28 28 0 0 0 92 14a24 24 0 0 0-44 10.6A18 18 0 0 0 36 58Z"
                />
            </svg>
            <svg
                viewBox="0 0 180 70"
                class="cloud-fast absolute top-[24%] right-[8%] w-24 text-white/75 drop-shadow-sm sm:w-36"
            >
                <path
                    fill="currentColor"
                    d="M36 58h108a20 20 0 0 0 3-39.8A28 28 0 0 0 92 14a24 24 0 0 0-44 10.6A18 18 0 0 0 36 58Z"
                />
            </svg>
            <svg
                viewBox="0 0 180 70"
                class="cloud-mid absolute bottom-[18%] left-[12%] w-24 text-white/80 drop-shadow-sm sm:w-32"
            >
                <path
                    fill="currentColor"
                    d="M36 58h108a20 20 0 0 0 3-39.8A28 28 0 0 0 92 14a24 24 0 0 0-44 10.6A18 18 0 0 0 36 58Z"
                />
            </svg>
        </div>

        <div class="relative flex w-full max-w-[520px] flex-col items-center">
            <!-- Flight arc + airplane (360x120 matches SVG viewBox 1:1, scaled cleanly per breakpoint) -->
            <div
                class="relative h-[120px] w-[360px] origin-center scale-[0.86] sm:scale-100 lg:scale-110"
            >
                <svg
                    viewBox="0 0 360 120"
                    class="size-full overflow-visible"
                    aria-hidden="true"
                >
                    <!-- Guide sky arc -->
                    <path
                        d="M 24 94 Q 180 6 336 94"
                        fill="none"
                        stroke="rgba(25,27,32,0.12)"
                        stroke-width="2"
                        stroke-dasharray="5 6"
                    />
                    <!-- Active RTL red contrail -->
                    <path
                        d="M 24 94 Q 180 6 336 94"
                        fill="none"
                        stroke="#d71920"
                        stroke-width="2.5"
                        stroke-linecap="round"
                        class="flight-trail"
                        :class="{ 'is-flying': flying }"
                    />
                    <!-- Departure point -->
                    <circle cx="24" cy="94" r="5" fill="#191b20" />
                    <circle
                        cx="24"
                        cy="94"
                        r="10"
                        fill="rgba(25,27,32,0.12)"
                    />
                    <!-- Destination point -->
                    <circle
                        cx="336"
                        cy="94"
                        r="6"
                        class="transition-colors duration-300"
                        :fill="completed ? '#16a34a' : '#d71920'"
                    />
                    <circle
                        cx="336"
                        cy="94"
                        r="12"
                        class="transition-all duration-300"
                        :fill="
                            completed
                                ? 'rgba(22,163,74,0.22)'
                                : 'rgba(215,25,32,0.18)'
                        "
                    />
                </svg>

                <!-- Airplane following the exact curve -->
                <div
                    class="flight-plane pointer-events-none absolute top-0 left-0 size-9 text-site-red drop-shadow-[0_6px_14px_rgba(215,25,32,0.35)]"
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

            <!-- Branding & status -->
            <p
                class="mt-3 text-[11px] font-bold tracking-[0.26em] text-site-red uppercase sm:mt-5"
            >
                RTL Immigration
            </p>
            <p
                class="mt-1.5 text-center text-[17px] font-semibold tracking-tight text-site-ink transition-all duration-300 sm:text-[19px]"
            >
                {{
                    completed
                        ? 'Cleared for takeoff'
                        : 'Preparing your global journey…'
                }}
            </p>

            <!-- Progress bar -->
            <div
                class="mt-4 h-1 w-44 overflow-hidden rounded-full bg-site-ink/10 sm:w-52"
                aria-hidden="true"
            >
                <div
                    class="h-full rounded-full bg-gradient-to-r from-site-red to-site-coral transition-all duration-[1100ms] ease-out"
                    :class="flying ? 'w-full' : 'w-0'"
                />
            </div>
        </div>
    </div>
</template>

<style scoped>
.flight-trail {
    stroke-dasharray: 350;
    stroke-dashoffset: 350;
    transition: stroke-dashoffset 1.1s cubic-bezier(0.22, 1, 0.36, 1);
}

.flight-trail.is-flying {
    stroke-dashoffset: 0;
}

.flight-plane {
    offset-path: path('M 24 94 Q 180 6 336 94');
    offset-distance: 0%;
    offset-rotate: auto 90deg;
    transition: offset-distance 1.1s cubic-bezier(0.22, 1, 0.36, 1);
}

.flight-plane.is-flying {
    offset-distance: 100%;
}

@keyframes cloud-drift {
    0%,
    100% {
        transform: translateX(-14px);
    }
    50% {
        transform: translateX(18px);
    }
}

.cloud-slow {
    animation: cloud-drift 9s ease-in-out infinite;
}

.cloud-mid {
    animation: cloud-drift 7s ease-in-out infinite reverse;
}

.cloud-fast {
    animation: cloud-drift 5.5s ease-in-out infinite;
}
</style>
