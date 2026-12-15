<script setup lang="ts">
import SiteButton from '@/components/website/SiteButton.vue';
import SiteImg from '@/components/website/SiteImg.vue';
import type { LinkValue, SiteImage } from '@/types/website';

/** About "Leadership message": framed portrait beside message, highlight callout and CTA. */
defineProps<{
    data: {
        image: SiteImage | null;
        eyebrow: string;
        title: string;
        description: string;
        text: string;
        highlight: string;
        detail: string;
        button: LinkValue;
    };
    dark?: boolean;
}>();
</script>

<template>
    <div
        class="site-container grid items-center gap-8 sm:gap-10 lg:grid-cols-[minmax(0,380px)_minmax(0,1fr)] lg:gap-14 xl:grid-cols-[420px_minmax(0,1fr)] xl:gap-20"
    >
        <div
            v-if="data.image"
            class="relative mx-auto w-full max-w-[440px] lg:max-w-none"
        >
            <div
                class="overflow-hidden rounded-[20px] shadow-[0_22px_52px_-26px_rgba(15,23,42,0.3)] ring-1"
                :class="dark ? 'ring-white/15' : 'ring-black/5'"
            >
                <SiteImg
                    :image="data.image"
                    class="aspect-[4/3] w-full object-cover sm:aspect-square lg:aspect-[4/5]"
                />
            </div>
            <span
                class="pointer-events-none absolute top-6 left-0 h-20 w-1.5 rounded-r-full bg-site-red"
                aria-hidden="true"
            />
        </div>

        <div class="min-w-0" :class="!data.image && 'lg:col-span-2'">
            <p v-if="data.eyebrow" class="site-eyebrow">
                {{ data.eyebrow }}
            </p>
            <h2
                class="site-title mt-4 whitespace-pre-line"
                :class="dark ? 'text-white' : 'text-site-ink'"
            >
                {{ data.title }}
            </h2>
            <p
                v-if="data.description"
                class="mt-6 max-w-[700px] text-[16px] leading-[1.7] sm:text-[17px]"
                :class="dark ? 'text-site-on-dark' : 'text-site-muted'"
            >
                {{ data.description }}
            </p>
            <p
                v-if="data.text"
                class="mt-4 max-w-[700px] text-[15px] leading-[1.7] sm:text-[16px]"
                :class="dark ? 'text-site-on-dark' : 'text-site-muted'"
            >
                {{ data.text }}
            </p>

            <div
                v-if="data.highlight || data.detail"
                class="mt-7 rounded-[16px] border p-5 sm:p-6"
                :class="
                    dark
                        ? 'border-white/10 bg-site-panel'
                        : 'border-site-line bg-site-sand/70'
                "
            >
                <p
                    v-if="data.highlight"
                    class="text-[18px] leading-6 font-bold sm:text-[20px]"
                    :class="dark ? 'text-white' : 'text-site-ink'"
                >
                    {{ data.highlight }}
                </p>
                <p
                    v-if="data.detail"
                    class="mt-2 text-[13px] leading-5 font-medium whitespace-pre-wrap"
                    :class="dark ? 'text-site-on-dark' : 'text-site-muted'"
                >
                    {{ data.detail }}
                </p>
            </div>

            <SiteButton
                v-if="data.button.url"
                :href="data.button.url"
                :variant="dark ? 'light' : 'primary'"
                class="mt-7 h-12 w-full sm:w-auto sm:min-w-[214px]"
                >{{ data.button.label }}</SiteButton
            >
        </div>
    </div>
</template>
