<script setup lang="ts">
import AppIcon from '@/components/panel/AppIcon.vue';
import SectionHeading from '@/components/website/SectionHeading.vue';
import SiteButton from '@/components/website/SiteButton.vue';
import SiteImg from '@/components/website/SiteImg.vue';
import type { LinkValue, SiteImage } from '@/types/website';

/** Invitation to partners: a photo beside key points and a button. */
defineProps<{
    data: {
        eyebrow: string;
        title: string;
        description: string;
        image: SiteImage | null;
        benefits: { text: string }[];
        button: LinkValue;
    };
    dark?: boolean;
}>();

// A small photo is never stretched past its own width, so it stays sharp.
const MAX_PHOTO_WIDTH = 520;
</script>

<template>
    <div
        class="site-container grid items-center gap-8 md:gap-12 lg:gap-16"
        :class="data.image && 'md:grid-cols-2'"
    >
        <div
            v-if="data.image"
            data-fx="photo"
            data-tilt="6"
            class="mx-auto w-full max-sm:px-3"
            :style="{
                maxWidth: `${Math.min(data.image.width ?? MAX_PHOTO_WIDTH, MAX_PHOTO_WIDTH)}px`,
            }"
        >
            <SiteImg
                :image="data.image"
                class="block h-auto w-full rounded-2xl"
            />
        </div>

        <div :class="data.image ? 'max-md:text-center' : 'mx-auto text-center'">
            <SectionHeading
                :eyebrow="data.eyebrow"
                :title="data.title"
                :description="data.description"
                :dark="dark"
            />
            <ul
                v-if="data.benefits.length"
                class="mt-6 grid gap-3 text-left"
                :class="
                    data.image ? 'max-md:mx-auto max-md:w-fit' : 'mx-auto w-fit'
                "
            >
                <li
                    v-for="(benefit, i) in data.benefits"
                    :key="i"
                    class="flex items-center gap-3 text-[16px] leading-6 font-semibold"
                    :class="dark ? 'text-white' : 'text-site-ink'"
                >
                    <span
                        class="flex size-7 shrink-0 items-center justify-center rounded-full bg-site-red text-white"
                    >
                        <AppIcon name="check" :size="18" />
                    </span>
                    {{ benefit.text }}
                </li>
            </ul>
            <SiteButton
                v-if="data.button.url && data.button.label"
                :href="data.button.url"
                size="lg"
                class="mt-8 max-sm:w-full"
            >
                {{ data.button.label }}
            </SiteButton>
        </div>
    </div>
</template>
