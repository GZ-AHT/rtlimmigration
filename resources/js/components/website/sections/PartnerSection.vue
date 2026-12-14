<script setup lang="ts">
import AppIcon from '@/components/panel/AppIcon.vue';
import SectionHeading from '@/components/website/SectionHeading.vue';
import SiteButton from '@/components/website/SiteButton.vue';
import SiteImg from '@/components/website/SiteImg.vue';
import { vScrollAnim } from '@/lib/scrollAnimation';
import type { LinkValue, SiteImage } from '@/types/website';

/** Invitation to partners: editorial split card with framed photo, benefits and CTA. */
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

const ICON_RULES: [string[], string][] = [
    [['team', 'experienc', 'expert', 'staff', 'advisor'], 'groups'],
    [['support', 'step', 'guid', 'help', 'assist'], 'support_agent'],
    [['grow', 'collaborat', 'scale', 'future'], 'trending_up'],
    [['partner', 'refer', 'network', 'connect'], 'handshake'],
    [['commission', 'earn', 'reward', 'pay', 'fee'], 'payments'],
    [['global', 'world', 'universit', 'countr'], 'public'],
    [['fast', 'quick', 'easy', 'simple'], 'bolt'],
    [['trust', 'verif', 'certif', 'qualit'], 'verified'],
];

const FALLBACK_ICONS = [
    'groups',
    'support_agent',
    'trending_up',
    'handshake',
    'public',
    'verified',
];

/** Picks a distinct contextual icon for each benefit point, with per-row fallback. */
function benefitIcon(text: string, index: number): string {
    const lower = text.toLowerCase();
    const matched = ICON_RULES.find(([keys]) =>
        keys.some((k) => lower.includes(k)),
    );

    return matched ? matched[1] : FALLBACK_ICONS[index % FALLBACK_ICONS.length];
}
</script>

<template>
    <div class="site-container">
        <div
            data-fx="panel"
            class="group/partner relative overflow-hidden rounded-[20px] border transition-shadow duration-300"
            :class="[
                dark
                    ? 'border-white/10 bg-site-panel shadow-[0_24px_60px_-24px_rgba(0,0,0,0.5)]'
                    : 'border-site-line bg-white shadow-[0_24px_60px_-24px_rgba(25,27,32,0.12)]',
                data.image &&
                    'grid lg:grid-cols-[minmax(0,460px)_minmax(0,1fr)] xl:grid-cols-[minmax(0,500px)_minmax(0,1fr)]',
            ]"
        >
            <!-- Top brand accent line -->
            <div
                class="pointer-events-none absolute inset-x-0 top-0 z-10 h-1 bg-gradient-to-r from-site-red via-[#ff5a5f] to-site-red-dark"
                aria-hidden="true"
            />

            <!-- Framed photo column -->
            <div
                v-if="data.image"
                class="p-3 pb-0 sm:p-5 sm:pb-0 lg:p-6 lg:pr-0"
            >
                <div
                    class="relative aspect-[4/3] w-full overflow-hidden rounded-[14px] bg-site-navy sm:aspect-[16/10] lg:aspect-auto lg:h-full lg:min-h-[420px]"
                >
                    <SiteImg
                        :image="data.image"
                        class="absolute inset-0 size-full object-cover transition-transform duration-700 ease-out group-hover/partner:scale-[1.03] motion-reduce:transform-none"
                    />
                    <div
                        class="pointer-events-none absolute inset-0 bg-gradient-to-t from-site-navy/35 via-transparent to-transparent ring-1 ring-black/10 ring-inset"
                        aria-hidden="true"
                    />
                </div>
            </div>

            <!-- Content & action column -->
            <div
                class="flex flex-col justify-center p-6 sm:p-9 lg:px-12 lg:py-11 xl:px-14 xl:py-12"
                :class="!data.image && 'mx-auto max-w-[780px] text-center'"
            >
                <SectionHeading
                    :eyebrow="data.eyebrow"
                    :title="data.title"
                    :description="data.description"
                    :dark="dark"
                />

                <ul
                    v-if="data.benefits.length"
                    class="mt-7 grid gap-2.5 text-left sm:gap-3"
                    :class="[
                        data.benefits.length > 3 && 'sm:grid-cols-2',
                        !data.image && 'mx-auto w-full max-w-[540px]',
                    ]"
                >
                    <li
                        v-for="(benefit, i) in data.benefits"
                        :key="i"
                        v-scroll-anim="{ role: 'body', index: i }"
                        class="group/item flex items-center gap-3.5 rounded-[12px] border px-4 py-3 text-[15px] leading-snug font-semibold transition-colors"
                        :class="
                            dark
                                ? 'border-white/10 bg-white/5 text-white hover:border-site-red/50 hover:bg-white/10'
                                : 'border-site-line/90 bg-site-surface/70 text-site-ink hover:border-site-red/35 hover:bg-site-blush-bg/60'
                        "
                    >
                        <span
                            class="grid size-9 shrink-0 place-items-center rounded-[10px] ring-1 transition-all duration-200 group-hover/item:scale-105 group-hover/item:bg-site-red group-hover/item:text-white group-hover/item:ring-site-red"
                            :class="
                                dark
                                    ? 'bg-site-red/20 text-site-coral ring-site-red/30'
                                    : 'bg-site-red/10 text-site-red ring-site-red/15'
                            "
                            aria-hidden="true"
                        >
                            <AppIcon
                                :name="benefitIcon(benefit.text, i)"
                                :size="20"
                            />
                        </span>
                        <span class="min-w-0 break-words">{{
                            benefit.text
                        }}</span>
                    </li>
                </ul>

                <div
                    v-if="data.button.url && data.button.label"
                    class="mt-7 border-t pt-6 sm:mt-8 sm:pt-7"
                    :class="[
                        dark ? 'border-white/10' : 'border-site-line',
                        !data.image && 'flex justify-center',
                    ]"
                >
                    <SiteButton
                        :href="data.button.url"
                        :variant="dark ? 'light' : 'primary'"
                        size="lg"
                        class="max-sm:w-full sm:min-w-[230px]"
                    >
                        {{ data.button.label }}
                    </SiteButton>
                </div>
            </div>
        </div>
    </div>
</template>
