<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useSite } from '@/composables/useSite';

/**
 * Figma wordmark: "RTL" plus the two-line tagline. An uploaded logo
 * (Site settings → Logo & branding) replaces it; the light logo is used on
 * dark backgrounds such as the footer. With `sized`, the logo takes the
 * header size chosen there, or the footer size when `dark`; `imgClass` caps
 * it to fit its bar.
 * A mobile logo, when uploaded, takes over on phones (under 640px).
 */
const props = withDefaults(
    defineProps<{ dark?: boolean; sized?: boolean; imgClass?: string }>(),
    { dark: false, sized: false, imgClass: '' },
);

const { site, text, media } = useSite();

// 0 or blank means automatic; with neither set the logo stays 44px high.
const size = computed(() => {
    const branding = (site.value.branding ?? {}) as Record<string, unknown>;
    const prefix = props.dark ? 'logo_footer' : 'logo';
    const width = props.sized ? Number(branding[`${prefix}_width`]) || 0 : 0;
    const height = props.sized ? Number(branding[`${prefix}_height`]) || 0 : 0;

    return {
        width: width ? `${width}px` : 'auto',
        height: height ? `${height}px` : width ? 'auto' : '2.75rem',
        // The written footer wordmark is 66px tall; a chosen height scales it.
        zoom: height ? height / 66 : 1,
    };
});
const name = computed(() => text('general', 'site_name') || 'RTL');
const tagline = computed(() => text('general', 'tagline'));
const image = computed(() =>
    props.dark
        ? (media.value?.logo_light ?? null)
        : (media.value?.logo ?? null),
);
// The footer (dark) keeps its light logo at every width.
const mobile = computed(() =>
    props.dark ? null : (media.value?.logo_mobile ?? null),
);
// "RTL Bangladesh" → "RTL": the Figma wordmark shows the first word only.
const mark = computed(() => name.value.split(/\s+/)[0]);
</script>

<template>
    <Link
        href="/"
        translate="no"
        class="notranslate inline-flex shrink-0 items-center gap-1.5"
        :aria-label="`${name}, home`"
    >
        <img
            v-if="mobile"
            :src="mobile.url"
            :alt="name"
            :width="mobile.width ?? undefined"
            :height="mobile.height ?? undefined"
            class="h-11 w-auto max-w-32 object-contain sm:hidden"
        />
        <img
            v-if="image"
            :src="image.url"
            :alt="name"
            :width="image.width ?? undefined"
            :height="image.height ?? undefined"
            :style="{ width: size.width, height: size.height }"
            class="object-contain object-left max-sm:object-center"
            :class="[imgClass, mobile && 'max-sm:hidden']"
        />
        <template v-else-if="dark">
            <span class="flex flex-col" :style="{ zoom: size.zoom }">
                <span class="text-[41px] leading-[45px] font-bold text-white">{{
                    mark
                }}</span>
                <span
                    v-if="tagline"
                    class="mt-2 text-[10px] leading-[13px] font-semibold text-white uppercase"
                    >{{ tagline }}</span
                >
            </span>
        </template>
        <span
            v-else
            class="items-center gap-1.5"
            :class="mobile ? 'hidden sm:flex' : 'flex'"
        >
            <span
                class="text-[28px] leading-none font-bold text-site-red sm:text-[43px] sm:leading-[47px]"
                >{{ mark }}</span
            >
            <span
                v-if="tagline"
                class="ml-1 w-[68px] text-[7.5px] leading-[11px] font-bold text-site-ink uppercase sm:w-[92px] sm:text-[10px] sm:leading-[15px]"
                >{{ tagline }}</span
            >
        </span>
    </Link>
</template>
