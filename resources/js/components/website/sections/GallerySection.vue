<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import SectionHeading from '@/components/website/SectionHeading.vue';
import SiteImg from '@/components/website/SiteImg.vue';
import type { SiteImage } from '@/types/website';

/** About "Success gallery": responsive portrait cards with click-to-enlarge lightbox. */
defineProps<{
    data: {
        eyebrow: string;
        title: string;
        description: string;
        items: { image: SiteImage | null; caption: string }[];
    };
    dark?: boolean;
}>();

const zoomed = ref<{ image: SiteImage; caption: string } | null>(null);

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && zoomed.value) {
        zoomed.value = null;
    }
}

onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <div class="site-container">
        <SectionHeading
            :eyebrow="data.eyebrow"
            :title="data.title"
            :description="data.description"
            :dark="dark"
            class="[&_h2]:sm:text-[38px] [&_h2]:sm:leading-[1.18] [&_h2]:sm:tracking-[-0.02em]"
        />
        <ul
            class="-mx-4 mt-8 no-scrollbar flex snap-x snap-mandatory scroll-px-4 gap-4 overflow-x-auto px-4 pt-1 pb-4 sm:-mx-6 sm:scroll-px-6 sm:gap-5 sm:px-6 md:mx-0 md:grid md:grid-cols-2 md:overflow-visible md:px-0 md:pt-0 md:pb-0 lg:mt-9 lg:grid-cols-4 lg:gap-6"
        >
            <li
                v-for="(item, i) in data.items"
                :key="i"
                class="w-[68vw] max-w-[260px] shrink-0 snap-start sm:w-[45vw] md:w-auto md:max-w-none"
            >
                <button
                    v-if="item.image"
                    type="button"
                    class="group flex w-full cursor-pointer flex-col overflow-hidden rounded-[18px] border border-site-line/70 bg-white p-3 text-left transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[0_18px_38px_-18px_rgba(15,23,42,0.22)] focus-visible:ring-4 focus-visible:ring-site-red/30 focus-visible:outline-none sm:p-3.5"
                    :aria-label="`Enlarge ${item.caption || item.image.alt}`"
                    @click="
                        zoomed = { image: item.image, caption: item.caption }
                    "
                >
                    <div
                        class="relative w-full overflow-hidden rounded-[12px] bg-site-sand"
                    >
                        <SiteImg
                            :image="item.image"
                            class="aspect-[242/320] w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
                        />
                        <span
                            class="pointer-events-none absolute right-2.5 bottom-2.5 grid size-8 place-items-center rounded-full bg-white/90 text-site-ink opacity-90 shadow-sm backdrop-blur-xs transition-opacity sm:opacity-0 sm:group-hover:opacity-100"
                            aria-hidden="true"
                        >
                            <AppIcon name="zoom_in" :size="16" />
                        </span>
                    </div>
                    <span
                        class="mt-3 flex items-center justify-between gap-2 px-1 text-[13px] leading-[18px] font-semibold text-site-ink"
                    >
                        <span class="truncate">{{ item.caption }}</span>
                    </span>
                </button>
            </li>
        </ul>

        <div
            v-if="zoomed"
            class="fixed inset-0 z-50 grid place-items-center bg-site-ink/85 p-4 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
            :aria-label="zoomed.caption || 'Image'"
            @click.self="zoomed = null"
        >
            <figure class="relative max-h-full max-w-4xl">
                <SiteImg
                    :image="zoomed.image"
                    eager
                    class="max-h-[82vh] w-auto rounded-[16px] object-contain shadow-2xl"
                />
                <figcaption
                    v-if="zoomed.caption"
                    class="mt-3 text-center text-[14px] font-medium text-white"
                >
                    {{ zoomed.caption }}
                </figcaption>
                <button
                    v-focus
                    type="button"
                    class="absolute top-3 right-3 grid size-10 cursor-pointer place-items-center rounded-full bg-white text-site-ink shadow-md transition-colors hover:bg-site-red hover:text-white sm:-top-4 sm:-right-4"
                    aria-label="Close"
                    @click="zoomed = null"
                >
                    ✕
                </button>
            </figure>
        </div>
    </div>
</template>
