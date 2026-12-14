<script setup lang="ts">
import { vScrollAnim } from '@/lib/scrollAnimation';
import SiteButton from '@/components/website/SiteButton.vue';
import { computed } from 'vue';
import type { LinkValue } from '@/types/website';

/**
 * Figma About "Consultation invitation" (node 12:359): red band with a white
 * button. The "light" style is a white band with a red button, for pages
 * where a red band would sit right above the red footer call to action.
 */
const props = defineProps<{
    data: {
        title: string;
        description: string;
        button: LinkValue;
        style?: 'red' | 'light';
    };
    dark?: boolean;
    customBg?: boolean;
}>();
const light = computed(() =>
    props.customBg ? !props.dark : props.data.style === 'light',
);
</script>

<template>
    <div
        :class="
            customBg
                ? light
                    ? 'bg-transparent'
                    : 'site-on-red bg-transparent'
                : light
                  ? 'border-t border-site-line bg-white'
                  : 'site-on-red bg-site-red'
        "
    >
        <div
            class="site-container flex flex-col gap-6 py-10 lg:min-h-[190px] lg:flex-row lg:items-center lg:justify-between lg:py-[45px]"
        >
            <div>
                <h2
                    v-scroll-anim="{ role: 'heading' }"
                    class="site-title"
                    :class="light ? 'text-site-ink' : 'text-white'"
                >
                    {{ data.title }}
                </h2>
                <p
                    v-if="data.description"
                    v-scroll-anim="{ role: 'description' }"
                    class="mt-[18px] text-[16px] leading-6"
                    :class="light ? 'text-site-muted' : 'text-[#fff1f1]'"
                >
                    {{ data.description }}
                </p>
            </div>
            <SiteButton
                v-if="data.button.url"
                :href="data.button.url"
                :variant="light ? 'primary' : 'light'"
                size="lg"
                class="w-full shrink-0 sm:w-[252px]"
                :class="!light && 'text-site-red'"
                >{{ data.button.label }}</SiteButton
            >
        </div>
    </div>
</template>
