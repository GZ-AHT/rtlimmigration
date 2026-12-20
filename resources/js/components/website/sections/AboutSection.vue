<script setup lang="ts">
import { computed, nextTick, onMounted, ref } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import ArrowLink from '@/components/website/ArrowLink.vue';
import SectionHeading from '@/components/website/SectionHeading.vue';
import SiteImg from '@/components/website/SiteImg.vue';
import { youtubeId } from '@/lib/youtube';
import type { LinkValue, SiteImage } from '@/types/website';

/** Figma "About and guidance" (node 12:97): photo or video with caption, text and numbered steps. */
const props = defineProps<{
    data: {
        media_type?: 'image' | 'video';
        image: SiteImage | null;
        video?: { url: string; mime: string } | null;
        youtube?: string;
        video_autoplay?: boolean;
        caption_eyebrow: string;
        caption: string;
        eyebrow: string;
        title: string;
        description: string;
        steps: { title: string; text: string }[];
        link: LinkValue;
    };
    dark?: boolean;
}>();

const mediaType = computed(() => props.data.media_type ?? 'image');
const ytId = computed(() => youtubeId(props.data.youtube));
const playing = ref(false);
const muted = ref(true);
const videoFailed = ref(false);
const autoplayAllowed = ref(false);
const videoEl = ref<HTMLVideoElement | null>(null);

const wantsVideo = computed(
    () =>
        mediaType.value === 'video' &&
        (!!ytId.value || (!!props.data.video && !videoFailed.value)),
);
const hasMedia = computed(() => wantsVideo.value || !!props.data.image);
const hasCaption = computed(() =>
    Boolean(props.data.caption || props.data.caption_eyebrow),
);
const isAutoplayLoop = computed(
    () => wantsVideo.value && !ytId.value && autoplayAllowed.value,
);
const showPlayOverlay = computed(
    () => wantsVideo.value && !isAutoplayLoop.value && !playing.value,
);

onMounted(() => {
    autoplayAllowed.value =
        Boolean(props.data.video_autoplay) &&
        !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
});

function startVideo(): void {
    playing.value = true;

    if (!ytId.value) {
        void nextTick(() => void videoEl.value?.play().catch(() => undefined));
    }
}

function toggleMute(): void {
    muted.value = !muted.value;

    if (videoEl.value) {
        videoEl.value.muted = muted.value;
    }
}
</script>

<template>
    <div
        class="site-container grid items-center gap-10 max-sm:gap-6 lg:grid-cols-[minmax(0,540px)_1fr] lg:gap-12 xl:grid-cols-[minmax(0,660px)_1fr] xl:gap-[68px]"
    >
        <div
            v-if="hasMedia"
            class="relative aspect-[11/10] w-full overflow-hidden rounded-[24px] max-sm:aspect-square lg:min-h-[540px] xl:min-h-[600px]"
            :class="wantsVideo && 'bg-site-ink'"
            data-fx="photo"
            :data-tilt="playing ? undefined : 8"
        >
            <!-- Video mode: YouTube embed (loaded only after click) -->
            <iframe
                v-if="wantsVideo && ytId && playing"
                class="absolute inset-0 size-full"
                :src="`https://www.youtube-nocookie.com/embed/${ytId}?autoplay=1&rel=0`"
                :title="data.title || 'About video'"
                allow="
                    autoplay;
                    encrypted-media;
                    picture-in-picture;
                    fullscreen;
                "
                referrerpolicy="strict-origin-when-cross-origin"
                allowfullscreen
            />

            <!-- Video mode: uploaded MP4/WebM -->
            <template v-else-if="wantsVideo && !ytId && data.video">
                <SiteImg
                    v-if="data.image && isAutoplayLoop"
                    :image="data.image"
                    class="absolute inset-0 block size-full"
                />
                <video
                    ref="videoEl"
                    class="absolute inset-0 size-full"
                    :class="
                        playing && !isAutoplayLoop
                            ? 'object-contain'
                            : 'object-cover'
                    "
                    :poster="data.image?.url"
                    :autoplay="isAutoplayLoop"
                    :loop="isAutoplayLoop"
                    :muted="isAutoplayLoop ? muted : false"
                    :controls="!isAutoplayLoop && playing"
                    :disablepictureinpicture="isAutoplayLoop"
                    :preload="isAutoplayLoop ? 'auto' : 'metadata'"
                    playsinline
                    @error="videoFailed = true"
                    @ended="!isAutoplayLoop && (playing = false)"
                >
                    <source
                        :src="data.video.url"
                        :type="data.video.mime"
                        @error="videoFailed = true"
                    />
                </video>
                <button
                    v-if="isAutoplayLoop"
                    type="button"
                    class="absolute top-4 right-4 z-10 grid size-10 place-items-center rounded-full bg-black/55 text-white backdrop-blur-sm transition-colors hover:bg-black/75 focus-visible:ring-2 focus-visible:ring-white focus-visible:outline-none"
                    :aria-label="muted ? 'Unmute video' : 'Mute video'"
                    @click="toggleMute"
                >
                    <AppIcon
                        :name="muted ? 'volume_off' : 'volume_up'"
                        :size="20"
                    />
                </button>
            </template>

            <!-- Static image (image mode, or fallback when video is unavailable) -->
            <SiteImg
                v-else-if="data.image"
                :image="data.image"
                class="absolute inset-0 block size-full"
            />

            <!-- Click-to-play cover for YouTube or uploaded video -->
            <button
                v-if="showPlayOverlay"
                type="button"
                class="group absolute inset-0 size-full cursor-pointer"
                aria-label="Play video"
                @click="startVideo"
            >
                <SiteImg
                    v-if="data.image"
                    :image="data.image"
                    class="pointer-events-none absolute inset-0 block size-full"
                />
                <img
                    v-else-if="ytId"
                    :src="`https://i.ytimg.com/vi/${ytId}/hqdefault.jpg`"
                    alt=""
                    loading="lazy"
                    class="pointer-events-none absolute inset-0 size-full object-cover"
                />
                <span
                    class="absolute inset-0 bg-black/20 transition-colors group-hover:bg-black/30"
                />
                <span
                    class="absolute left-1/2 grid size-[76px] -translate-x-1/2 -translate-y-1/2 place-items-center rounded-full bg-site-red text-white shadow-[0_10px_30px_rgba(0,0,0,0.35)] transition-transform group-hover:scale-110 group-focus-visible:ring-4 group-focus-visible:ring-white max-sm:size-14"
                    :class="hasCaption ? 'top-[42%]' : 'top-1/2'"
                >
                    <AppIcon name="play_arrow" :size="40" />
                </span>
            </button>

            <div
                v-if="hasCaption && (!playing || isAutoplayLoop)"
                data-fx="float"
                class="pointer-events-none absolute right-4 bottom-4 left-4 z-10 rounded-[16px] bg-white px-[22px] py-4 sm:right-6 sm:bottom-7 sm:left-6"
            >
                <p
                    class="text-[11px] leading-[14.3px] font-semibold text-site-red uppercase"
                >
                    {{ data.caption_eyebrow }}
                </p>
                <p
                    class="mt-2 text-[15px] leading-[19.5px] font-medium text-site-ink"
                >
                    {{ data.caption }}
                </p>
            </div>
        </div>
        <div :class="!hasMedia && 'lg:col-span-2'">
            <SectionHeading
                :eyebrow="data.eyebrow"
                :title="data.title"
                :dark="dark"
            />
            <p
                v-if="data.description"
                class="mt-[22px] max-w-[568px] text-[16px] leading-[25px] max-sm:mt-4 max-sm:line-clamp-3 max-sm:text-[15px] max-sm:leading-[23px]"
                :class="dark ? 'text-[#cfd0d3]' : 'text-site-muted'"
            >
                {{ data.description }}
            </p>
            <ol
                v-if="data.steps.length"
                class="mt-[18px] flex flex-col gap-[21px] max-sm:mt-5 max-sm:gap-3"
            >
                <li
                    v-for="(step, i) in data.steps"
                    :key="i"
                    class="grid grid-cols-[40px_1fr] gap-[15px]"
                >
                    <span
                        class="grid h-8 place-items-center rounded-[10px] text-[12px] leading-[17.4px] font-semibold"
                        :class="
                            dark
                                ? 'bg-site-chip text-site-coral'
                                : 'bg-site-sand text-site-red'
                        "
                        >{{ String(i + 1).padStart(2, '0') }}</span
                    >
                    <span>
                        <span
                            class="block text-[15px] leading-[21.75px] font-semibold"
                            :class="dark ? 'text-white' : 'text-site-ink'"
                            >{{ step.title }}</span
                        >
                        <span
                            class="block text-[13px] leading-[16.9px] max-sm:hidden"
                            :class="
                                dark ? 'text-site-soft-gray' : 'text-site-muted'
                            "
                            >{{ step.text }}</span
                        >
                    </span>
                </li>
            </ol>
            <ArrowLink
                v-if="data.link.url"
                :href="data.link.url"
                :tone="dark ? 'white' : 'red'"
                class="mt-[42px] text-[15px] max-sm:mt-6"
                >{{ data.link.label }}</ArrowLink
            >
        </div>
    </div>
</template>
