<script setup lang="ts">
import { ref } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';

/**
 * iPhone-style "slide to answer", used to call us: the ringing knob is dragged
 * to the end of the track to dial. A tap or the Enter key dials too, because
 * the knob is an ordinary tel: link.
 */
const props = defineProps<{ phone: string }>();

const href = () => `tel:${props.phone.replace(/\s/g, '')}`;

const track = ref<HTMLElement | null>(null);
const x = ref(0);
const dragging = ref(false);
let start = 0;
let max = 0;
let moved = false;

function down(event: PointerEvent): void {
    const knob = event.currentTarget as HTMLElement;

    // 4px of padding on each side of the track.
    max = (track.value?.clientWidth ?? 0) - knob.offsetWidth - 8;
    start = event.clientX;
    moved = false;
    dragging.value = true;
    knob.setPointerCapture(event.pointerId);
}

function move(event: PointerEvent): void {
    if (!dragging.value) {
        return;
    }

    const distance = event.clientX - start;

    moved ||= Math.abs(distance) > 6;
    x.value = Math.min(max, Math.max(0, distance));
}

function up(): void {
    if (!dragging.value) {
        return;
    }

    dragging.value = false;

    if (max > 0 && x.value >= max * 0.8) {
        x.value = max;
        window.location.href = href();
        window.setTimeout(() => (x.value = 0), 900);
    } else {
        x.value = 0;
    }
}

/** The click that follows a drag must not dial a half-finished slide. */
function click(event: MouseEvent): void {
    if (moved) {
        event.preventDefault();
        moved = false;
    }
}
</script>

<template>
    <!-- Light frosted glass: a faint green tint, a bright rim and a top highlight. -->
    <div
        ref="track"
        class="relative h-14 rounded-full bg-linear-to-b from-white/70 to-[#25d366]/15 p-1 shadow-[inset_0_1px_1px_#fff,inset_0_-2px_6px_rgba(37,211,102,0.12),0_4px_14px_rgba(15,23,42,0.08)] ring-1 ring-[#25d366]/25 backdrop-blur-md backdrop-saturate-150"
    >
        <span
            class="slide-hint pointer-events-none absolute inset-0 grid place-items-center pl-10 text-[15px] font-medium select-none"
            :style="{ opacity: Math.max(0, 1 - x / 90) }"
            aria-hidden="true"
            >slide to call ››</span
        >
        <a
            :href="href()"
            draggable="false"
            :aria-label="`Call us on ${phone}`"
            class="relative grid size-12 cursor-grab touch-none place-items-center rounded-full bg-[#25d366] text-white outline-none select-none focus-visible:ring-4 focus-visible:ring-[#25d366]/40 active:cursor-grabbing"
            :class="
                dragging
                    ? ''
                    : 'transition-transform duration-300 ease-out motion-reduce:transition-none'
            "
            :style="{ transform: `translateX(${x}px)` }"
            @pointerdown="down"
            @pointermove="move"
            @pointerup="up"
            @pointercancel="up"
            @click="click"
        >
            <span
                v-if="!dragging && !x"
                class="slide-pulse absolute inset-0 rounded-full bg-[#25d366]"
                aria-hidden="true"
            />
            <span
                class="relative grid size-6 place-items-center leading-none"
                :class="!dragging && !x && 'slide-ring'"
            >
                <AppIcon name="call" :size="24" />
            </span>
        </a>
    </div>
</template>

<style scoped>
/* A band of light sweeping across the words, as on the iPhone lock screen. */
.slide-hint {
    background: linear-gradient(
            100deg,
            rgb(25 27 32 / 0.45) 35%,
            #191b20 50%,
            rgb(25 27 32 / 0.45) 65%
        )
        0 0 / 250% 100%;
    background-clip: text;
    color: transparent;
    animation: slide-shine 2.2s linear infinite;
}

.slide-ring {
    animation: slide-ring 1.6s ease-in-out infinite;
}

.slide-pulse {
    animation: slide-pulse 1.6s ease-out infinite;
}

@keyframes slide-shine {
    from {
        background-position: 100% 0;
    }

    to {
        background-position: -50% 0;
    }
}

@keyframes slide-ring {
    0%,
    50%,
    100% {
        transform: rotate(0);
    }

    5%,
    15%,
    25% {
        transform: rotate(-18deg);
    }

    10%,
    20%,
    30% {
        transform: rotate(18deg);
    }
}

@keyframes slide-pulse {
    from {
        opacity: 0.6;
        transform: scale(1);
    }

    to {
        opacity: 0;
        transform: scale(1.5);
    }
}

@media (prefers-reduced-motion: reduce) {
    .slide-hint,
    .slide-ring,
    .slide-pulse {
        animation: none;
    }

    .slide-hint {
        color: #191b20;
    }
}
</style>
