<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import SectionHeading from '@/components/website/SectionHeading.vue';
import SiteImg from '@/components/website/SiteImg.vue';
import type { SiteImage } from '@/types/website';

export type SuccessStoryItem = {
    image: SiteImage | null;
    category: string;
    visa_type: string;
    qualification: string;
    location: string;
};

/**
 * Filterable Visa Success Stories showcase: category pills, clean uncropped
 * poster cards with structured Visa / Qualification / Destination metadata,
 * desktop prev/next carousel arrows, mobile touch swipe, and lightbox view.
 */
const props = defineProps<{
    data: {
        eyebrow: string;
        title: string;
        description: string;
        show_filters?: boolean;
        items: SuccessStoryItem[];
    };
    dark?: boolean;
}>();

const activeCategory = ref('All');
const trackRef = ref<HTMLElement | null>(null);
const canPrev = ref(false);
const canNext = ref(false);
const zoomedIndex = ref<number | null>(null);

const categories = computed(() => {
    const unique: string[] = [];
    for (const item of props.data.items ?? []) {
        const cat = String(item.category ?? '').trim();
        if (cat !== '' && !unique.includes(cat)) {
            unique.push(cat);
        }
    }
    return unique.length ? ['All', ...unique] : [];
});

const visibleItems = computed(() => {
    const items = props.data.items ?? [];
    if (activeCategory.value === 'All') {
        return items;
    }
    return items.filter(
        (item) => String(item.category ?? '').trim() === activeCategory.value,
    );
});

const lightboxSlides = computed(() =>
    visibleItems.value.filter(
        (item): item is SuccessStoryItem & { image: SiteImage } =>
            item.image !== null,
    ),
);

const zoomed = computed(() =>
    zoomedIndex.value !== null
        ? (lightboxSlides.value[zoomedIndex.value] ?? null)
        : null,
);

function updateScrollButtons(): void {
    const el = trackRef.value;
    if (!el) {
        canPrev.value = false;
        canNext.value = false;
        return;
    }
    canPrev.value = el.scrollLeft > 4;
    canNext.value = el.scrollLeft + el.clientWidth < el.scrollWidth - 4;
}

function slide(dir: -1 | 1): void {
    const el = trackRef.value;
    if (!el) return;
    const step = Math.max(280, Math.round(el.clientWidth * 0.72));
    el.scrollBy({ left: dir * step, behavior: 'smooth' });
}

watch(activeCategory, async () => {
    zoomedIndex.value = null;
    await nextTick();
    trackRef.value?.scrollTo({ left: 0, behavior: 'smooth' });
    updateScrollButtons();
});

watch(
    () => visibleItems.value.length,
    async () => {
        await nextTick();
        updateScrollButtons();
    },
);

function openLightbox(item: SuccessStoryItem): void {
    if (!item.image) return;
    const idx = lightboxSlides.value.findIndex((s) => s.image === item.image);
    if (idx >= 0) {
        zoomedIndex.value = idx;
    }
}

function stepLightbox(delta: number): void {
    if (zoomedIndex.value === null || lightboxSlides.value.length < 2) return;
    zoomedIndex.value =
        (zoomedIndex.value + delta + lightboxSlides.value.length) %
        lightboxSlides.value.length;
}

function onKeydown(event: KeyboardEvent): void {
    if (zoomedIndex.value === null) return;
    if (event.key === 'Escape') {
        zoomedIndex.value = null;
    } else if (event.key === 'ArrowRight') {
        stepLightbox(1);
    } else if (event.key === 'ArrowLeft') {
        stepLightbox(-1);
    }
}

onMounted(() => {
    updateScrollButtons();
    window.addEventListener('resize', updateScrollButtons, { passive: true });
    window.addEventListener('keydown', onKeydown);
});

onUnmounted(() => {
    window.removeEventListener('resize', updateScrollButtons);
    window.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div class="site-container">
        <div class="mx-auto max-w-[760px] text-center">
            <SectionHeading
                :eyebrow="data.eyebrow"
                :title="data.title"
                :description="data.description"
                :dark="dark"
                class="[&_h2]:text-center [&_p:first-child]:mx-auto [&_p:last-child]:mx-auto"
            />
        </div>

        <!-- Category filter tabs -->
        <div
            v-if="data.show_filters !== false && categories.length > 1"
            class="-mx-4 mt-7 no-scrollbar flex snap-x gap-2.5 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:justify-center sm:overflow-visible sm:px-0 sm:pb-0 lg:mt-8"
            role="tablist"
            aria-label="Filter success stories"
        >
            <button
                v-for="cat in categories"
                :key="cat"
                type="button"
                role="tab"
                :aria-selected="activeCategory === cat"
                class="shrink-0 cursor-pointer snap-start rounded-full border px-5 py-2 text-[13px] font-semibold whitespace-nowrap transition-all duration-200 focus-visible:ring-4 focus-visible:ring-site-red/30 focus-visible:outline-none sm:min-w-[96px]"
                :class="
                    activeCategory === cat
                        ? 'border-site-red bg-site-red text-white shadow-[0_8px_20px_-8px_rgba(219,30,37,0.6)]'
                        : dark
                          ? 'border-white/15 bg-white/5 text-white/85 hover:border-site-coral hover:text-white'
                          : 'border-site-line bg-white text-site-ink hover:border-site-red hover:text-site-red'
                "
                @click="activeCategory = cat"
            >
                {{ cat }}
            </button>
        </div>

        <p
            v-if="!visibleItems.length"
            class="mt-8 rounded-[16px] border border-site-line bg-white p-8 text-center text-[15px] text-site-muted"
        >
            Success stories will appear here soon.
        </p>

        <!-- Carousel track with prev/next buttons -->
        <div v-else class="relative mt-8 lg:mt-10">
            <button
                type="button"
                class="absolute top-1/2 -left-4 z-10 hidden size-10 -translate-y-1/2 cursor-pointer place-items-center rounded-full border shadow-md transition-all duration-200 focus-visible:ring-4 focus-visible:ring-site-red/30 focus-visible:outline-none disabled:pointer-events-none disabled:opacity-0 md:grid lg:-left-5"
                :class="
                    dark
                        ? 'border-white/15 bg-site-panel text-white hover:border-site-coral hover:text-site-coral'
                        : 'border-site-line bg-white text-site-ink hover:border-site-red hover:text-site-red'
                "
                :disabled="!canPrev"
                aria-label="Previous stories"
                @click="slide(-1)"
            >
                <AppIcon name="chevron_left" :size="22" />
            </button>

            <ul
                ref="trackRef"
                class="-mx-4 no-scrollbar flex snap-x snap-mandatory scroll-px-4 gap-5 overflow-x-auto scroll-smooth px-4 pt-1 pb-4 sm:mx-0 sm:scroll-px-0 sm:px-0"
                @scroll.passive="updateScrollButtons"
            >
                <li
                    v-for="(item, i) in visibleItems"
                    :key="`${activeCategory}-${i}`"
                    class="w-[78vw] max-w-[330px] shrink-0 snap-start sm:w-[calc((100%-1.25rem)/2)] sm:max-w-none lg:w-[calc((100%-2.5rem)/3)]"
                >
                    <article
                        class="group flex h-full flex-col rounded-[18px] border p-3 transition-all duration-200 hover:-translate-y-0.5"
                        :class="
                            dark
                                ? 'border-white/10 bg-site-panel hover:border-site-coral/35 hover:shadow-[0_20px_44px_-22px_rgba(0,0,0,0.5)]'
                                : 'border-site-line bg-white shadow-[0_14px_34px_-22px_rgba(15,23,42,0.16)] hover:border-site-red/30 hover:shadow-[0_22px_46px_-20px_rgba(15,23,42,0.2)]'
                        "
                    >
                        <button
                            v-if="item.image"
                            type="button"
                            class="relative block w-full cursor-pointer overflow-hidden rounded-[12px] bg-site-surface/50 text-left focus-visible:ring-4 focus-visible:ring-site-red/30 focus-visible:outline-none"
                            :aria-label="`Enlarge ${item.visa_type || item.location || 'success story'}`"
                            @click="openLightbox(item)"
                        >
                            <SiteImg
                                :image="item.image"
                                class="aspect-[4/5] w-full !object-contain transition-transform duration-300 group-hover:scale-[1.02]"
                            />
                            <span
                                class="pointer-events-none absolute top-2.5 right-2.5 grid size-8 place-items-center rounded-full bg-white/90 text-site-ink opacity-90 shadow-xs backdrop-blur-xs transition-all duration-200 group-hover:bg-site-red group-hover:text-white sm:opacity-0 sm:group-hover:opacity-100"
                                aria-hidden="true"
                            >
                                <AppIcon name="zoom_in" :size="16" />
                            </span>
                        </button>

                        <div
                            v-if="
                                item.visa_type ||
                                item.qualification ||
                                item.location
                            "
                            class="mt-3 flex flex-1 flex-col justify-center gap-2 rounded-[12px] border px-3.5 py-3 text-[13px] leading-snug"
                            :class="
                                dark
                                    ? 'border-white/10 bg-white/[0.04]'
                                    : 'border-site-line/80 bg-site-surface/40'
                            "
                        >
                            <div
                                v-if="item.visa_type"
                                class="flex items-center gap-2.5"
                            >
                                <AppIcon
                                    name="badge"
                                    :size="16"
                                    :class="
                                        dark
                                            ? 'text-site-coral'
                                            : 'text-site-navy/80'
                                    "
                                />
                                <span
                                    class="truncate font-semibold"
                                    :class="
                                        dark ? 'text-white' : 'text-site-ink'
                                    "
                                    >{{ item.visa_type }}</span
                                >
                            </div>
                            <div
                                v-if="item.qualification"
                                class="flex items-center gap-2.5"
                            >
                                <AppIcon
                                    name="school"
                                    :size="16"
                                    :class="
                                        dark
                                            ? 'text-site-coral'
                                            : 'text-site-navy/80'
                                    "
                                />
                                <span
                                    class="truncate"
                                    :class="
                                        dark
                                            ? 'text-white/85'
                                            : 'text-site-ink/85'
                                    "
                                    >{{ item.qualification }}</span
                                >
                            </div>
                            <div
                                v-if="item.location"
                                class="flex items-center gap-2.5"
                            >
                                <AppIcon
                                    name="flight"
                                    :size="16"
                                    :class="
                                        dark
                                            ? 'text-site-coral'
                                            : 'text-site-navy/80'
                                    "
                                />
                                <span
                                    class="truncate"
                                    :class="
                                        dark
                                            ? 'text-white/85'
                                            : 'text-site-ink/85'
                                    "
                                    >{{ item.location }}</span
                                >
                            </div>
                        </div>
                    </article>
                </li>
            </ul>

            <button
                type="button"
                class="absolute top-1/2 -right-4 z-10 hidden size-10 -translate-y-1/2 cursor-pointer place-items-center rounded-full border shadow-md transition-all duration-200 focus-visible:ring-4 focus-visible:ring-site-red/30 focus-visible:outline-none disabled:pointer-events-none disabled:opacity-0 md:grid lg:-right-5"
                :class="
                    dark
                        ? 'border-white/15 bg-site-panel text-white hover:border-site-coral hover:text-site-coral'
                        : 'border-site-line bg-white text-site-ink hover:border-site-red hover:text-site-red'
                "
                :disabled="!canNext"
                aria-label="Next stories"
                @click="slide(1)"
            >
                <AppIcon name="chevron_right" :size="22" />
            </button>
        </div>

        <!-- Lightbox -->
        <div
            v-if="zoomed"
            class="fixed inset-0 z-50 grid place-items-center bg-site-ink/90 p-4 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            :aria-label="zoomed.visa_type || 'Success story'"
            @click.self="zoomedIndex = null"
        >
            <figure
                class="relative flex max-h-full max-w-4xl flex-col items-center"
            >
                <SiteImg
                    :image="zoomed.image"
                    eager
                    class="max-h-[78vh] w-auto rounded-[16px] bg-white !object-contain shadow-2xl"
                />
                <figcaption
                    class="mt-4 flex flex-wrap items-center justify-center gap-2 text-center text-[13px] font-medium text-white"
                >
                    <span
                        v-if="zoomed.visa_type"
                        class="rounded-full bg-white/15 px-3 py-1"
                        >{{ zoomed.visa_type }}</span
                    >
                    <span
                        v-if="zoomed.qualification"
                        class="rounded-full bg-white/15 px-3 py-1"
                        >{{ zoomed.qualification }}</span
                    >
                    <span
                        v-if="zoomed.location"
                        class="rounded-full bg-site-red px-3 py-1"
                        >{{ zoomed.location }}</span
                    >
                    <span
                        v-if="lightboxSlides.length > 1 && zoomedIndex !== null"
                        class="px-2 text-white/75"
                    >
                        {{ zoomedIndex + 1 }} / {{ lightboxSlides.length }}
                    </span>
                </figcaption>

                <button
                    v-if="lightboxSlides.length > 1"
                    type="button"
                    class="absolute top-1/2 left-2 grid size-10 -translate-y-1/2 cursor-pointer place-items-center rounded-full bg-white/90 text-site-ink shadow-md transition-colors hover:bg-site-red hover:text-white sm:-left-14"
                    aria-label="Previous image"
                    @click.stop="stepLightbox(-1)"
                >
                    <AppIcon name="chevron_left" :size="22" />
                </button>
                <button
                    v-if="lightboxSlides.length > 1"
                    type="button"
                    class="absolute top-1/2 right-2 grid size-10 -translate-y-1/2 cursor-pointer place-items-center rounded-full bg-white/90 text-site-ink shadow-md transition-colors hover:bg-site-red hover:text-white sm:-right-14"
                    aria-label="Next image"
                    @click.stop="stepLightbox(1)"
                >
                    <AppIcon name="chevron_right" :size="22" />
                </button>
                <button
                    v-focus
                    type="button"
                    class="absolute top-3 right-3 grid size-10 cursor-pointer place-items-center rounded-full bg-white text-site-ink shadow-md transition-colors hover:bg-site-red hover:text-white sm:-top-4 sm:-right-4"
                    aria-label="Close"
                    @click="zoomedIndex = null"
                >
                    <AppIcon name="close" :size="18" />
                </button>
            </figure>
        </div>
    </div>
</template>
