<script setup lang="ts">
import { computed, ref } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import { youtubeId } from '@/lib/youtube';
import type { SiteImage } from '@/types/website';

/**
 * A video the visitor presses play on: a YouTube link, or an uploaded file.
 * Nothing is loaded from YouTube's player until then. SectionRenderer leaves
 * the whole section out while it has neither.
 */
const props = defineProps<{
    data: {
        eyebrow: string;
        title: string;
        description: string;
        youtube: string;
        video: { url: string; mime: string } | null;
        image: SiteImage | null;
    };
}>();

const id = computed(() => youtubeId(props.data.youtube));
const playing = ref(false);
const poster = computed(
    () =>
        props.data.image?.url ??
        (id.value ? `https://i.ytimg.com/vi/${id.value}/hqdefault.jpg` : ''),
);
</script>

<template>
    <div class="site-container">
        <div
            v-if="data.eyebrow || data.title || data.description"
            class="mx-auto mb-8 max-w-[720px] text-center max-sm:mb-5"
        >
            <p
                v-if="data.eyebrow"
                class="text-[11px] leading-4 font-semibold tracking-[1.2px] text-site-red uppercase"
            >
                {{ data.eyebrow }}
            </p>
            <h2
                v-if="data.title"
                class="mt-3 text-[32px] leading-[1.1] font-bold tracking-[-0.03em] whitespace-pre-line text-site-ink sm:text-[48px]"
            >
                {{ data.title }}
            </h2>
            <p
                v-if="data.description"
                class="mt-4 text-[16px] leading-6 text-site-muted max-sm:text-[15px]"
            >
                {{ data.description }}
            </p>
        </div>

        <div
            class="relative mx-auto aspect-video w-full max-w-[960px] overflow-hidden rounded-[20px] bg-site-ink shadow-[0_18px_44px_rgba(0,0,0,0.16)] max-sm:rounded-[12px]"
        >
            <template v-if="id">
                <iframe
                    v-if="playing"
                    class="absolute inset-0 size-full"
                    :src="`https://www.youtube-nocookie.com/embed/${id}?autoplay=1&rel=0`"
                    :title="data.title || 'Video'"
                    allow="
                        autoplay;
                        encrypted-media;
                        picture-in-picture;
                        fullscreen;
                    "
                    referrerpolicy="strict-origin-when-cross-origin"
                    allowfullscreen
                />
                <button
                    v-else
                    type="button"
                    class="group absolute inset-0 size-full cursor-pointer"
                    aria-label="Play video"
                    @click="playing = true"
                >
                    <img
                        :src="poster"
                        alt=""
                        loading="lazy"
                        class="size-full object-cover"
                    />
                    <span
                        class="absolute inset-0 bg-black/20 transition-colors group-hover:bg-black/30"
                    />
                    <span
                        class="absolute top-1/2 left-1/2 grid size-[76px] -translate-x-1/2 -translate-y-1/2 place-items-center rounded-full bg-site-red text-white shadow-[0_10px_30px_rgba(0,0,0,0.35)] transition-transform group-hover:scale-110 group-focus-visible:ring-4 group-focus-visible:ring-white max-sm:size-14"
                    >
                        <AppIcon name="play_arrow" :size="40" />
                    </span>
                </button>
            </template>
            <video
                v-else-if="data.video"
                class="absolute inset-0 size-full object-contain"
                controls
                playsinline
                preload="metadata"
                :poster="data.image?.url"
            >
                <source :src="data.video.url" :type="data.video.mime" />
            </video>
        </div>
    </div>
</template>
