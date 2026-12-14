<script setup lang="ts">
import type { SiteImage } from '@/types/website';

/**
 * Background for inner-page headers (page header, page intro, contact
 * header): a warm brand-tinted wash (or custom colour / photo + overlay),
 * two soft glows, a fine dot grid and a dashed "flight path" with pulsing
 * destination marks. Styles live in resources/css/app.css under .page-banner.
 */
withDefaults(
    defineProps<{
        dark?: boolean;
        wash?: boolean;
        image?: SiteImage | null;
        overlay?: Record<string, string> | null;
        animation?: boolean;
    }>(),
    {
        dark: false,
        wash: true,
        image: null,
        overlay: null,
        animation: true,
    },
);
</script>

<template>
    <div
        class="page-banner pointer-events-none absolute inset-0 -z-10 overflow-hidden"
        :class="[dark && 'page-banner--dark', !wash && 'page-banner--plain']"
        aria-hidden="true"
    >
        <img
            v-if="image"
            :src="image.url"
            :alt="image.alt || ''"
            :width="image.width ?? undefined"
            :height="image.height ?? undefined"
            decoding="async"
            fetchpriority="high"
            class="absolute inset-0 size-full object-cover"
        />
        <div
            v-if="image && overlay"
            class="absolute inset-0"
            :style="overlay"
        />
        <template v-if="animation">
            <span class="page-banner__glow page-banner__glow--red" />
            <span class="page-banner__glow page-banner__glow--rose" />
            <span class="page-banner__dots" />
            <svg
                class="page-banner__art"
                viewBox="0 0 900 400"
                preserveAspectRatio="xMaxYMid slice"
                fill="none"
            >
                <path
                    class="page-banner__route-faint"
                    d="M-10 360 C 150 330 230 130 420 150 S 640 330 760 190 S 860 60 920 40"
                />
                <path
                    class="page-banner__route"
                    d="M-10 360 C 150 330 230 130 420 150 S 640 330 760 190 S 860 60 920 40"
                />
                <g class="page-banner__pin" style="--d: 0s">
                    <circle
                        cx="420"
                        cy="150"
                        r="5"
                        class="page-banner__pin-dot"
                    />
                    <circle
                        cx="420"
                        cy="150"
                        r="5"
                        class="page-banner__pin-ring"
                    />
                </g>
                <g class="page-banner__pin" style="--d: 1.1s">
                    <circle
                        cx="760"
                        cy="190"
                        r="5"
                        class="page-banner__pin-dot"
                    />
                    <circle
                        cx="760"
                        cy="190"
                        r="5"
                        class="page-banner__pin-ring"
                    />
                </g>
                <g class="page-banner__pin" style="--d: 2.2s">
                    <circle
                        cx="860"
                        cy="62"
                        r="6"
                        class="page-banner__pin-dot"
                    />
                    <circle
                        cx="860"
                        cy="62"
                        r="6"
                        class="page-banner__pin-ring"
                    />
                </g>
                <circle cx="640" cy="290" r="2.5" class="page-banner__spark" />
                <circle cx="300" cy="215" r="2" class="page-banner__spark" />
                <circle cx="520" cy="95" r="2" class="page-banner__spark" />
            </svg>
        </template>
        <span class="page-banner__edge" />
    </div>
</template>
