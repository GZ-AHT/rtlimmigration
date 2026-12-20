<script setup lang="ts">
import { computed } from 'vue';
import SectionHeading from '@/components/website/SectionHeading.vue';
import SiteImg from '@/components/website/SiteImg.vue';
import SiteLink from '@/components/website/SiteLink.vue';
import type { SiteImage } from '@/types/website';

export type CountrySliderItem = {
    name: string;
    image: SiteImage | null;
    url: string;
};

/**
 * Infinite-loop country slider: clean floating pill/card tiles pairing a
 * circular flag/country image with its name and optional link. Can be placed
 * on the homepage or any CMS page.
 */
const props = defineProps<{
    data: {
        eyebrow: string;
        title: string;
        description: string;
        direction?: 'left' | 'right';
        speed?: number;
        pause_on_hover?: boolean;
        items: CountrySliderItem[];
    };
    dark?: boolean;
}>();

const validItems = computed(() =>
    (props.data.items ?? []).filter(
        (item) => Boolean(item.image) || String(item.name ?? '').trim() !== '',
    ),
);

// Tile small lists so each half-track comfortably spans wide desktop screens.
const loopItems = computed(() => {
    const base = validItems.value;
    if (!base.length) return [];
    const copies = Math.max(1, Math.ceil(8 / base.length));
    return Array.from({ length: copies }, () => base).flat();
});

const durationSeconds = computed(() => {
    const count = Math.max(1, loopItems.value.length);
    const speed = Math.max(1, Math.min(10, Number(props.data.speed ?? 4)));
    return Math.max(8, Math.round((count * 4) / (0.4 + speed * 0.18)));
});

function safeHref(raw: string): string | null {
    const url = String(raw ?? '').trim();
    if (!url) return null;
    if (
        url.startsWith('/') ||
        url.startsWith('#') ||
        /^https?:\/\//i.test(url)
    ) {
        return url;
    }
    return null;
}
</script>

<template>
    <div class="w-full overflow-hidden">
        <div
            v-if="data.eyebrow || data.title || data.description"
            class="site-container mb-8 text-center lg:mb-10"
        >
            <SectionHeading
                :eyebrow="data.eyebrow"
                :title="data.title"
                :description="data.description"
                :dark="dark"
                class="[&_h2]:text-center [&_p:first-child]:mx-auto [&_p:last-child]:mx-auto"
            />
        </div>

        <div
            v-if="loopItems.length"
            class="rtl-country-marquee relative py-3"
            :class="
                data.pause_on_hover !== false && 'rtl-country-marquee--pause'
            "
            role="region"
            aria-label="Destination countries"
        >
            <div
                class="rtl-country-track flex w-max items-center"
                :class="
                    data.direction === 'right'
                        ? 'rtl-country-track--right'
                        : 'rtl-country-track--left'
                "
                :style="{ '--marquee-duration': `${durationSeconds}s` }"
            >
                <ul
                    v-for="copy in 2"
                    :key="copy"
                    class="flex shrink-0 items-center gap-4 pr-4 sm:gap-5 sm:pr-5"
                    :aria-hidden="copy === 2 ? 'true' : undefined"
                >
                    <li
                        v-for="(item, i) in loopItems"
                        :key="`${copy}-${i}`"
                        class="shrink-0"
                    >
                        <component
                            :is="safeHref(item.url) ? SiteLink : 'div'"
                            v-bind="
                                safeHref(item.url)
                                    ? {
                                          href: safeHref(item.url),
                                          tabindex: copy === 2 ? -1 : undefined,
                                      }
                                    : {}
                            "
                            class="group flex min-w-[200px] items-center gap-3.5 rounded-[14px] border px-4 py-3 transition-all duration-200 sm:min-w-[235px] sm:gap-4 sm:px-5 sm:py-3.5"
                            :class="[
                                dark
                                    ? 'border-white/10 bg-site-panel text-white shadow-[0_10px_28px_-14px_rgba(0,0,0,0.45)]'
                                    : 'border-site-line/65 bg-white text-site-ink shadow-[0_10px_28px_-14px_rgba(15,23,42,0.14)]',
                                safeHref(item.url) &&
                                    (dark
                                        ? 'hover:-translate-y-0.5 hover:border-site-coral/50'
                                        : 'hover:-translate-y-0.5 hover:border-site-red/35 hover:shadow-[0_14px_32px_-14px_rgba(15,23,42,0.2)]'),
                            ]"
                        >
                            <span
                                v-if="item.image"
                                class="grid size-11 shrink-0 overflow-hidden rounded-full bg-site-surface ring-1 ring-black/5 sm:size-12"
                            >
                                <SiteImg
                                    :image="item.image"
                                    :alt="item.name || item.image.alt"
                                    class="size-full object-cover"
                                />
                            </span>
                            <span
                                v-if="item.name"
                                class="text-[15px] font-semibold tracking-[-0.01em] whitespace-nowrap sm:text-[16px]"
                            >
                                {{ item.name }}
                            </span>
                        </component>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</template>

<style scoped>
.rtl-country-marquee {
    -webkit-mask-image: linear-gradient(
        to right,
        transparent,
        #000 5%,
        #000 95%,
        transparent
    );
    mask-image: linear-gradient(
        to right,
        transparent,
        #000 5%,
        #000 95%,
        transparent
    );
}

@keyframes rtl-marquee-left {
    0% {
        transform: translate3d(0, 0, 0);
    }
    100% {
        transform: translate3d(-50%, 0, 0);
    }
}

@keyframes rtl-marquee-right {
    0% {
        transform: translate3d(-50%, 0, 0);
    }
    100% {
        transform: translate3d(0, 0, 0);
    }
}

.rtl-country-track {
    will-change: transform;
}

.rtl-country-track--left {
    animation: rtl-marquee-left var(--marquee-duration, 28s) linear infinite;
}

.rtl-country-track--right {
    animation: rtl-marquee-right var(--marquee-duration, 28s) linear infinite;
}

.rtl-country-marquee--pause:hover .rtl-country-track,
.rtl-country-marquee--pause:focus-within .rtl-country-track {
    animation-play-state: paused;
}

@media (prefers-reduced-motion: reduce) {
    .rtl-country-marquee {
        overflow-x: auto;
        -webkit-mask-image: none;
        mask-image: none;
        scrollbar-width: none;
    }

    .rtl-country-marquee::-webkit-scrollbar {
        display: none;
    }

    .rtl-country-track--left,
    .rtl-country-track--right {
        animation: none;
    }

    .rtl-country-track > ul:nth-child(2) {
        display: none;
    }
}
</style>
