<script setup lang="ts">
import { computed } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import ArrowLink from '@/components/website/ArrowLink.vue';
import SectionHeading from '@/components/website/SectionHeading.vue';
import SiteButton from '@/components/website/SiteButton.vue';
import SiteImg from '@/components/website/SiteImg.vue';
import type { LinkValue, SiteImage } from '@/types/website';

type HighlightInput = { icon?: string; text?: string };

/**
 * Photo beside formatted text (REQ §5 page builder) with configurable photo
 * aspect ratio (natural/uncropped by default), two-tone heading, two-column
 * icon highlight grid, and CTA pill button or text link.
 */
const props = defineProps<{
    data: {
        eyebrow: string;
        title: string;
        title_accent?: string;
        content: string;
        highlights?: HighlightInput[];
        image: SiteImage | null;
        image_side: 'left' | 'right';
        image_ratio?: 'auto' | '16/10' | '3/2' | '4/3' | 'square' | '588/496';
        link: LinkValue;
        link_style?: 'button' | 'link';
    };
    dark?: boolean;
}>();

const DEFAULT_ICONS = [
    'school',
    'public',
    'description',
    'volunteer_activism',
    'layers',
    'groups',
    'verified',
    'work',
    'flight_takeoff',
    'support_agent',
    'check_circle',
];

const RATIO_CLASS: Record<string, string> = {
    auto: 'h-auto w-full !object-contain',
    '16/10': 'aspect-[16/10] w-full',
    '3/2': 'aspect-[3/2] w-full',
    '4/3': 'aspect-[4/3] w-full',
    square: 'aspect-square w-full',
    '588/496': 'aspect-[588/496] w-full',
};

const imageClass = computed(
    () => RATIO_CLASS[props.data.image_ratio ?? 'auto'] ?? RATIO_CLASS.auto,
);

const parsed = computed(() => {
    const custom = (props.data.highlights ?? [])
        .map((item, i) => ({
            icon: item.icon || DEFAULT_ICONS[i % DEFAULT_ICONS.length],
            text: String(item.text ?? '').trim(),
            html: '',
        }))
        .filter((item) => item.text !== '');

    if (custom.length) {
        return { proseHtml: props.data.content || '', grid: custom };
    }

    const html = props.data.content || '';
    const ulMatch = html.match(/<ul\b[^>]*>([\s\S]*?)<\/ul>/i);

    if (!ulMatch) {
        return { proseHtml: html, grid: [] };
    }

    const items: { icon: string; text: string; html: string }[] = [];
    const liRegex = /<li\b[^>]*>([\s\S]*?)<\/li>/gi;
    let match: RegExpExecArray | null;

    while ((match = liRegex.exec(ulMatch[1])) !== null) {
        const inner = match[1]
            .replace(/^\s*<p\b[^>]*>([\s\S]*?)<\/p>\s*$/i, '$1')
            .trim();
        if (inner) {
            items.push({
                icon: DEFAULT_ICONS[items.length % DEFAULT_ICONS.length],
                text: '',
                html: inner,
            });
        }
    }

    if (!items.length) {
        return { proseHtml: html, grid: [] };
    }

    return {
        proseHtml: html.replace(ulMatch[0], '').trim(),
        grid: items,
    };
});
</script>

<template>
    <div
        class="site-container grid grid-cols-1 items-center gap-10 lg:grid-cols-[minmax(0,1.08fr)_minmax(0,0.92fr)] lg:gap-12 xl:gap-16"
    >
        <div
            v-if="data.image"
            class="min-w-0 overflow-hidden rounded-[24px] shadow-[0_24px_60px_-28px_rgba(15,23,42,0.28)] ring-1"
            :class="[
                data.image_side === 'right' && 'lg:order-2',
                dark ? 'ring-white/15' : 'ring-black/5',
            ]"
        >
            <SiteImg :image="data.image" :class="imageClass" />
        </div>
        <div
            class="min-w-0"
            :class="!data.image && 'lg:col-span-2 lg:max-w-[820px]'"
        >
            <SectionHeading
                :eyebrow="data.eyebrow"
                :title="data.title"
                :title-accent="data.title_accent"
                :dark="dark"
                class="[&_h2]:text-[32px] [&_h2]:leading-[1.14] [&_h2]:sm:text-[38px] [&_h2]:lg:text-[42px]"
            />
            <!-- eslint-disable-next-line vue/no-v-html -- sanitised server-side by App\Support\Content\RichText -->
            <div
                v-if="parsed.proseHtml"
                class="site-prose mt-6"
                :class="dark && 'text-site-on-dark [&_strong]:text-white'"
                v-html="parsed.proseHtml"
            />
            <ul
                v-if="parsed.grid.length"
                class="mt-7 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2"
            >
                <li
                    v-for="(item, i) in parsed.grid"
                    :key="i"
                    class="flex items-start gap-3.5"
                >
                    <span
                        class="grid size-11 shrink-0 place-items-center rounded-[12px]"
                        :class="
                            dark
                                ? 'bg-site-red/20 text-site-coral'
                                : 'bg-site-blush-bg text-site-red ring-1 ring-site-red/10'
                        "
                    >
                        <AppIcon :name="item.icon" :size="20" />
                    </span>
                    <span
                        v-if="item.text"
                        class="pt-0.5 text-[14px] leading-[1.45] font-semibold sm:text-[15px]"
                        :class="dark ? 'text-white/90' : 'text-site-ink'"
                    >
                        {{ item.text }}
                    </span>
                    <!-- eslint-disable-next-line vue/no-v-html -- sanitised server-side by App\Support\Content\RichText -->
                    <span
                        v-else
                        class="pt-0.5 text-[14px] leading-[1.45] font-semibold sm:text-[15px]"
                        :class="dark ? 'text-white/90' : 'text-site-ink'"
                        v-html="item.html"
                    />
                </li>
            </ul>
            <div v-if="data.link.url" class="mt-8">
                <ArrowLink
                    v-if="data.link_style === 'link'"
                    :href="data.link.url"
                    :tone="dark ? 'white' : 'red'"
                    class="text-[15px]"
                    >{{ data.link.label }}</ArrowLink
                >
                <SiteButton
                    v-else
                    :href="data.link.url"
                    :variant="dark ? 'light' : 'primary'"
                    arrow="→"
                    class="h-[50px] rounded-full px-7"
                    >{{ data.link.label }}</SiteButton
                >
            </div>
        </div>
    </div>
</template>
