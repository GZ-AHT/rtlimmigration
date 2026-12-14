<script setup lang="ts">
import ArrowLink from '@/components/website/ArrowLink.vue';
import SectionHeading from '@/components/website/SectionHeading.vue';
import SiteImg from '@/components/website/SiteImg.vue';
import type { LinkValue, SiteImage } from '@/types/website';

/** Figma "About and guidance" (node 12:97): photo with caption, text and numbered steps. */
defineProps<{
    data: {
        image: SiteImage | null;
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
</script>

<template>
    <div
        class="site-container grid items-center gap-10 max-sm:gap-6 lg:grid-cols-[minmax(0,540px)_1fr] lg:gap-12 xl:grid-cols-[minmax(0,660px)_1fr] xl:gap-[68px]"
    >
        <div v-if="data.image" class="relative" data-fx="photo" data-tilt="8">
            <SiteImg
                :image="data.image"
                class="relative aspect-[11/10] w-full rounded-[24px] max-sm:aspect-square lg:min-h-[540px] xl:min-h-[600px]"
            />
            <div
                v-if="data.caption || data.caption_eyebrow"
                data-fx="float"
                class="absolute right-4 bottom-4 left-4 rounded-[16px] bg-white px-[22px] py-4 sm:right-6 sm:bottom-7 sm:left-6"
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
        <div :class="!data.image && 'lg:col-span-2'">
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
