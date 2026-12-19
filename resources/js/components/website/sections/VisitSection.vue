<script setup lang="ts">
import AppIcon from '@/components/panel/AppIcon.vue';
import SiteArrow from '@/components/website/SiteArrow.vue';
import type { LinkValue } from '@/types/website';

/**
 * Figma Contact "Meet us in Dhaka": address beside a map (OpenStreetMap,
 * loaded only when scrolled near), a Google Maps link, and tips for the
 * first conversation.
 */
defineProps<{
    data: {
        eyebrow: string;
        title: string;
        note: string;
        map_link: LinkValue;
        tips_title: string;
        tips: { text: string }[];
        tips_note: string;
    };
    records: { address: string; embed: string | null; map_url: string } | null;
}>();
</script>

<template>
    <div class="site-container">
        <div
            class="grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.25fr)] lg:items-stretch lg:gap-10 xl:grid-cols-[minmax(0,1fr)_744px]"
        >
            <div class="min-w-0 lg:pt-1">
                <p v-if="data.eyebrow" class="site-eyebrow">
                    {{ data.eyebrow }}
                </p>
                <h2
                    class="site-title mt-4 whitespace-pre-line text-site-ink lg:mt-3"
                >
                    {{ data.title }}
                </h2>
                <p
                    v-if="records?.address"
                    class="mt-5 inline-flex items-start gap-2.5 text-[17px] leading-6 font-semibold text-site-ink lg:mt-4.5"
                >
                    <AppIcon
                        name="location_on"
                        :size="20"
                        class="mt-0.5 shrink-0 text-site-red"
                    />
                    <span>{{ records.address }}</span>
                </p>
                <p
                    v-if="data.note"
                    class="mt-1.5 text-[14px] leading-5 text-site-muted"
                >
                    {{ data.note }}
                </p>
            </div>
            <div
                class="relative h-64 min-w-0 overflow-hidden rounded-[20px] border border-site-line bg-site-surface shadow-[0_14px_34px_rgba(15,23,42,0.08)] sm:h-80 lg:h-full lg:min-h-[300px]"
            >
                <iframe
                    v-if="records?.embed"
                    :src="records.embed"
                    :title="`Map: ${records.address}`"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    class="absolute inset-0 size-full border-0"
                />
                <a
                    v-if="records?.map_url"
                    :href="records.map_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="absolute top-3 left-3 flex h-11 items-center gap-2.5 rounded-site-btn border border-site-line/80 bg-white/95 px-4 text-[14px] font-semibold text-site-red shadow-[0_8px_20px_rgba(15,23,42,0.12)] backdrop-blur-sm transition hover:bg-white sm:top-4 sm:left-4 sm:h-12 sm:min-w-[232px] sm:text-[15px]"
                >
                    <AppIcon
                        name="map"
                        :size="18"
                        class="shrink-0 text-site-red"
                    />
                    <span>{{
                        data.map_link.label || 'Open in Google Maps'
                    }}</span>
                    <SiteArrow class="ml-auto" />
                </a>
            </div>
        </div>

        <div
            v-if="data.tips.length || data.tips_title"
            class="mt-8 border-t border-site-line/70 pt-7 lg:mt-9 lg:pt-8"
        >
            <p
                v-if="data.tips_title"
                class="text-[11px] leading-3.5 font-semibold text-site-red uppercase"
            >
                {{ data.tips_title }}
            </p>
            <ol class="mt-5 grid gap-3 md:grid-cols-3 lg:mt-4.75">
                <li
                    v-for="(tip, i) in data.tips"
                    :key="i"
                    class="flex gap-4 text-[14px] leading-5 font-medium text-site-ink"
                >
                    <span
                        class="pt-px text-[11px] font-semibold text-site-red"
                        >{{ String(i + 1).padStart(2, '0') }}</span
                    >
                    {{ tip.text }}
                </li>
            </ol>
            <p
                v-if="data.tips_note"
                class="mt-3 text-[12px] leading-4 text-site-muted"
            >
                {{ data.tips_note }}
            </p>
        </div>
    </div>
</template>
