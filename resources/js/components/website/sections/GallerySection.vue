<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import SectionHeading from '@/components/website/SectionHeading.vue';
import SiteImg from '@/components/website/SiteImg.vue';
import type { SiteImage } from '@/types/website';

/** About "Success gallery": full-bleed editorial portrait cards with interactive lightbox. */
const props = defineProps<{
    data: {
        eyebrow: string;
        title: string;
        description: string;
        items: { image: SiteImage | null; caption: string }[];
    };
    dark?: boolean;
}>();

const slides = computed(() =>
    props.data.items.filter(
        (item): item is { image: SiteImage; caption: string } =>
            item.image !== null,
    ),
);
const zoomedIndex = ref<number | null>(null);
const zoomed = computed(() =>
    zoomedIndex.value !== null
        ? (slides.value[zoomedIndex.value] ?? null)
        : null,
);

function openSlide(item: { image: SiteImage | null; caption: string }): void {
    const idx = slides.value.findIndex((s) => s.image === item.image);
    if (idx >= 0) {
        zoomedIndex.value = idx;
    }
}

function stepSlide(delta: number): void {
    if (zoomedIndex.value === null || slides.value.length < 2) {
        return;
    }
    zoomedIndex.value =
        (zoomedIndex.value + delta + slides.value.length) % slides.value.length;
}

function onKeydown(event: KeyboardEvent): void {
    if (zoomedIndex.value === null) {
        return;
    }
    if (event.key === 'Escape') {
        zoomedIndex.value = null;
    } else if (event.key === 'ArrowRight') {
        stepSlide(1);
    } else if (event.key === 'ArrowLeft') {
        stepSlide(-1);
    }
}

onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <div class="site-container">
        <div
            class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between lg:gap-12"
        >
            <SectionHeading
                :eyebrow="data.eyebrow"
                :title="data.title"
                :dark="dark"
                class="[&_h2]:sm:text-[38px] [&_h2]:sm:leading-[1.16] [&_h2]:sm:tracking-[-0.025em]"
            />
            <p
                v-if="data.description"
                class="max-w-[420px] text-[15px] leading-[1.65] sm:text-[16px]"
                :class="dark ? 'text-site-on-dark' : 'text-site-muted'"
            >
                {{ data.description }}
            </p>
        </div>

        <ul
            class="-mx-4 mt-8 no-scrollbar flex snap-x snap-mandatory scroll-px-4 gap-4 overflow-x-auto px-4 pt-1 pb-4 sm:-mx-6 sm:scroll-px-6 sm:gap-5 sm:px-6 md:mx-0 md:grid md:grid-cols-2 md:overflow-visible md:px-0 md:pt-0 md:pb-0 lg:mt-10 lg:grid-cols-4 lg:gap-6"
        >
            <li
                v-for="(item, i) in data.items"
                :key="i"
                class="w-[70vw] max-w-[270px] shrink-0 snap-start sm:w-[45vw] md:w-auto md:max-w-none"
            >
                <button
                    v-if="item.image"
                    type="button"
                    class="group flex w-full cursor-pointer flex-col overflow-hidden rounded-[18px] border bg-white text-left shadow-[0_14px_34px_-22px_rgba(15,23,42,0.16)] transition-all duration-200 hover:-translate-y-1 hover:shadow-[0_22px_44px_-20px_rgba(15,23,42,0.22)] focus-visible:ring-4 focus-visible:ring-site-red/35 focus-visible:outline-none"
                    :class="
                        dark
                            ? 'border-white/15 bg-site-panel'
                            : 'border-site-line/80 hover:border-site-red/30'
                    "
                    :aria-label="`Enlarge ${item.caption || item.image.alt}`"
                    @click="openSlide(item)"
                >
                    <div
                        class="relative w-full overflow-hidden bg-site-surface/50 p-2"
                    >
                        <SiteImg
                            :image="item.image"
                            class="aspect-[3/4] w-full rounded-[12px] !object-contain transition-transform duration-300 group-hover:scale-[1.02]"
                        />
                        <span
                            class="pointer-events-none absolute top-3.5 right-3.5 grid size-8 place-items-center rounded-full bg-white/90 text-site-ink opacity-90 shadow-xs backdrop-blur-xs transition-all duration-200 group-hover:bg-site-red group-hover:text-white sm:opacity-0 sm:group-hover:opacity-100"
                            aria-hidden="true"
                        >
                            <AppIcon name="zoom_in" :size="16" />
                        </span>
                    </div>
                    <div
                        class="flex items-center gap-2.5 border-t px-3.5 py-3"
                        :class="
                            dark ? 'border-white/10' : 'border-site-line/70'
                        "
                    >
                        <span
                            class="grid size-6 shrink-0 place-items-center rounded-md text-[11px] font-bold"
                            :class="
                                dark
                                    ? 'bg-site-red/20 text-site-coral'
                                    : 'bg-site-blush-bg text-site-red'
                            "
                        >
                            {{ String(i + 1).padStart(2, '0') }}
                        </span>
                        <span
                            class="truncate text-[13px] leading-snug font-semibold"
                            :class="dark ? 'text-white' : 'text-site-ink'"
                        >
                            {{ item.caption || item.image.alt }}
                        </span>
                    </div>
                </button>
            </li>
        </ul>

        <div
            v-if="zoomed"
            class="fixed inset-0 z-50 grid place-items-center bg-site-ink/90 p-4 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            :aria-label="zoomed.caption || 'Image'"
            @click.self="zoomedIndex = null"
        >
            <figure
                class="relative flex max-h-full max-w-4xl flex-col items-center"
            >
                <SiteImg
                    :image="zoomed.image"
                    eager
                    class="max-h-[80vh] w-auto rounded-[18px] object-contain shadow-2xl ring-1 ring-white/15"
                />
                <figcaption
                    class="mt-4 flex flex-wrap items-center justify-center gap-3 text-center text-[14px] font-medium text-white"
                >
                    <span v-if="zoomed.caption">{{ zoomed.caption }}</span>
                    <span
                        v-if="slides.length > 1 && zoomedIndex !== null"
                        class="rounded-full bg-white/15 px-2.5 py-0.5 text-[12px] text-white/85"
                    >
                        {{ zoomedIndex + 1 }} / {{ slides.length }}
                    </span>
                </figcaption>

                <button
                    v-if="slides.length > 1"
                    type="button"
                    class="absolute top-1/2 left-2 grid size-10 -translate-y-1/2 cursor-pointer place-items-center rounded-full bg-white/90 text-site-ink shadow-md transition-colors hover:bg-site-red hover:text-white sm:-left-14"
                    aria-label="Previous image"
                    @click.stop="stepSlide(-1)"
                >
                    <AppIcon name="chevron_left" :size="22" />
                </button>
                <button
                    v-if="slides.length > 1"
                    type="button"
                    class="absolute top-1/2 right-2 grid size-10 -translate-y-1/2 cursor-pointer place-items-center rounded-full bg-white/90 text-site-ink shadow-md transition-colors hover:bg-site-red hover:text-white sm:-right-14"
                    aria-label="Next image"
                    @click.stop="stepSlide(1)"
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
