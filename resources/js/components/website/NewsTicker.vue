<script setup lang="ts">
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';
import SiteLink from '@/components/website/SiteLink.vue';
import { reducedMotion } from '@/lib/scrollAnimation';
import type { TickerConfig } from '@/lib/scrollAnimation';

/**
 * Optional news ticker (Website CMS → Scroll animation). The messages are
 * measured once and repeated until one group is wider than the screen, then
 * two identical groups slide by exactly one group's width: the loop never
 * jumps and never shows a gap. Hovering or focusing pauses it. Visitors who
 * prefer reduced motion get the messages as a static, wrapped list.
 */
const props = defineProps<{ ticker: TickerConfig }>();

const messages = computed(() => props.ticker.messages ?? []);
const frame = ref<HTMLElement | null>(null);
const sizer = ref<HTMLElement | null>(null);
const copies = ref(1);
const groupWidth = ref(0);
const still = ref(false);

const duration = computed(() =>
    groupWidth.value
        ? `${(groupWidth.value / props.ticker.speed).toFixed(2)}s`
        : '0s',
);
const repeated = computed(() =>
    Array.from({ length: copies.value }, () => messages.value).flat(),
);

function measure(): void {
    if (!frame.value || !sizer.value) {
        return;
    }

    const unit = sizer.value.getBoundingClientRect().width;

    if (unit <= 0) {
        return;
    }

    copies.value = Math.max(
        1,
        Math.ceil(frame.value.getBoundingClientRect().width / unit),
    );
    groupWidth.value = unit * copies.value;
}

let resizer: ResizeObserver | undefined;
let query: MediaQueryList | undefined;
const onMotionChange = (): void => {
    still.value = reducedMotion();
};

onMounted(() => {
    still.value = reducedMotion();
    query = window.matchMedia('(prefers-reduced-motion: reduce)');
    query.addEventListener('change', onMotionChange);
    measure();
    resizer = new ResizeObserver(measure);
    if (frame.value) {
        resizer.observe(frame.value);
    }
    if (sizer.value) {
        resizer.observe(sizer.value);
    }
    // Web fonts change the text width after first paint.
    document.fonts?.ready.then(measure);
});
onBeforeUnmount(() => {
    resizer?.disconnect();
    query?.removeEventListener('change', onMotionChange);
});
watch(messages, () => nextTick(measure));
</script>

<template>
    <section
        v-if="messages.length"
        aria-label="News"
        data-ticker
        class="bg-site-navy text-white"
    >
        <div class="site-container flex items-center gap-4 py-2.5 max-sm:gap-3">
            <span
                v-if="ticker.label"
                class="shrink-0 rounded-full bg-site-red px-3 py-1 text-[11px] leading-none font-semibold tracking-[0.06em] uppercase"
                >{{ ticker.label }}</span
            >
            <div
                ref="frame"
                class="group/ticker relative min-w-0 flex-1 overflow-hidden"
                :class="
                    still
                        ? ''
                        : '[mask-image:linear-gradient(to_right,transparent,#000_24px,#000_calc(100%-24px),transparent)]'
                "
            >
                <ul
                    v-if="still"
                    class="flex flex-wrap gap-x-8 gap-y-1 text-[13px] leading-5"
                >
                    <li v-for="(m, i) in messages" :key="i">
                        <SiteLink
                            v-if="m.url"
                            :href="m.url"
                            class="underline-offset-2 hover:underline"
                            >{{ m.text }}</SiteLink
                        >
                        <template v-else>{{ m.text }}</template>
                    </li>
                </ul>
                <template v-else>
                    <!-- Invisible: one copy of the messages, measured to size the loop. -->
                    <ul
                        ref="sizer"
                        aria-hidden="true"
                        class="pointer-events-none invisible absolute flex w-max text-[13px] leading-5 whitespace-nowrap"
                    >
                        <li v-for="(m, i) in messages" :key="i" class="pr-12">
                            {{ m.text }}
                        </li>
                    </ul>
                    <div
                        class="flex w-max will-change-transform"
                        :class="
                            ticker.pause_on_hover
                                ? 'group-focus-within/ticker:[animation-play-state:paused] group-hover/ticker:[animation-play-state:paused]'
                                : ''
                        "
                        :style="{
                            animation: `ticker-slide ${duration} linear infinite ${ticker.direction === 'left_to_right' ? 'reverse' : 'normal'}`,
                        }"
                    >
                        <ul
                            v-for="group in 2"
                            :key="group"
                            class="flex shrink-0 text-[13px] leading-5 whitespace-nowrap"
                            :aria-hidden="group === 2 || undefined"
                        >
                            <li
                                v-for="(m, i) in repeated"
                                :key="i"
                                class="pr-12"
                            >
                                <SiteLink
                                    v-if="m.url"
                                    :href="m.url"
                                    :tabindex="group === 2 ? -1 : undefined"
                                    class="underline-offset-2 hover:underline"
                                    >{{ m.text }}</SiteLink
                                >
                                <template v-else>{{ m.text }}</template>
                            </li>
                        </ul>
                    </div>
                </template>
            </div>
        </div>
    </section>
</template>
