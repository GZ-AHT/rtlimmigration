<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';

/**
 * "Back to top" button: appears after scrolling down a screen or so. SiteLaunchers
 * places it at the bottom right, on top of the contact buttons.
 */
const visible = ref(false);
let frame = 0;
function update(): void {
    frame = 0;
    visible.value = window.scrollY > 600;
}

function onScroll(): void {
    if (!frame) {
        frame = requestAnimationFrame(update);
    }
}

function toTop(): void {
    const reduce = window.matchMedia(
        '(prefers-reduced-motion: reduce)',
    ).matches;
    window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
    // Move focus to the page start so keyboard users do not lose their place.
    document.getElementById('main')?.focus({ preventScroll: true });
}

onMounted(() => {
    update();
    window.addEventListener('scroll', onScroll, { passive: true });
});

onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll);

    if (frame) {
        cancelAnimationFrame(frame);
    }
});
</script>

<template>
    <button
        type="button"
        aria-label="Back to top"
        :tabindex="visible ? 0 : -1"
        :aria-hidden="!visible"
        class="group grid size-12 shrink-0 cursor-pointer place-items-center rounded-full border border-site-red/20 bg-white text-site-red shadow-[0_8px_22px_rgba(15,23,42,0.18)] transition-[opacity,transform,background-color,color] duration-300 hover:bg-site-red hover:text-white focus-visible:ring-4 focus-visible:ring-site-red/30 focus-visible:outline-none active:scale-90 motion-reduce:transition-none"
        :class="
            visible
                ? 'pointer-events-auto translate-y-0 opacity-100'
                : 'pointer-events-none translate-y-3 opacity-0'
        "
        @click="toTop"
    >
        <AppIcon
            name="keyboard_double_arrow_up"
            :size="26"
            class="transition-transform duration-300 group-hover:-translate-y-0.5 motion-reduce:transition-none"
        />
    </button>
</template>
