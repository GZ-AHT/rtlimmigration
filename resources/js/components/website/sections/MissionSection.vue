<script setup lang="ts">
import AppIcon from '@/components/panel/AppIcon.vue';
import SectionHeading from '@/components/website/SectionHeading.vue';
import { vScrollAnim } from '@/lib/scrollAnimation';

/** About "Mission and vision": dual contrast showcase panels + numbered core values. */
defineProps<{
    data: {
        eyebrow: string;
        title: string;
        cards: {
            eyebrow: string;
            title: string;
            text: string;
            text2: string;
        }[];
        values: { label: string }[];
    };
    dark?: boolean;
}>();

const valueIcons = ['auto_awesome', 'verified_user', 'favorite', 'public'];
</script>

<template>
    <div class="relative overflow-hidden">
        <!-- Ambient brand glow behind the dark showcase -->
        <div
            class="pointer-events-none absolute -top-28 -right-24 size-[380px] rounded-full bg-site-red/15 blur-3xl"
            aria-hidden="true"
        />
        <div
            class="pointer-events-none absolute -bottom-24 -left-24 size-[320px] rounded-full bg-site-coral/10 blur-3xl"
            aria-hidden="true"
        />

        <div class="relative site-container">
            <SectionHeading
                :eyebrow="data.eyebrow"
                :title="data.title"
                :dark="dark"
                class="[&_h2]:mt-[14px] [&_h2]:sm:text-[42px] [&_h2]:sm:leading-[1.16] [&_h2]:sm:tracking-[-0.025em]"
                :class="dark && '[&>p:first-child]:text-[#ff9ca2]'"
            />

            <div
                class="-mx-4 mt-8 no-scrollbar flex snap-x snap-mandatory scroll-px-4 gap-4 overflow-x-auto px-4 pt-1 pb-4 sm:-mx-6 sm:scroll-px-6 sm:gap-6 sm:px-6 md:mx-0 md:grid md:grid-cols-2 md:overflow-visible md:px-0 md:pt-0 md:pb-0 lg:mt-10"
            >
                <article
                    v-for="(card, i) in data.cards"
                    :key="i"
                    v-scroll-anim="{ role: 'body', index: i }"
                    class="relative flex w-[86vw] max-w-[420px] shrink-0 snap-start flex-col overflow-hidden rounded-[24px] border p-6 transition-all duration-200 hover:-translate-y-0.5 sm:w-[70vw] sm:p-8 md:w-auto md:max-w-none lg:min-h-[390px] lg:p-10"
                    :class="
                        i === 0
                            ? 'border-white/12 bg-white/[0.04] shadow-[0_24px_60px_-24px_rgba(0,0,0,0.45)] backdrop-blur-xs'
                            : 'border-white/25 bg-gradient-to-br from-white to-site-blush-panel shadow-[0_24px_60px_-24px_rgba(0,0,0,0.45)]'
                    "
                >
                    <span
                        class="pointer-events-none absolute top-4 right-6 text-[64px] leading-none font-black tracking-tighter select-none sm:text-[78px]"
                        :class="
                            i === 0
                                ? 'text-white/[0.06]'
                                : 'text-site-red/[0.08]'
                        "
                        aria-hidden="true"
                    >
                        {{ String(i + 1).padStart(2, '0') }}
                    </span>

                    <div class="relative flex items-center gap-2.5">
                        <span
                            class="grid size-8 place-items-center rounded-lg"
                            :class="
                                i === 0
                                    ? 'bg-site-red/20 text-[#ff9ca2]'
                                    : 'bg-site-red/10 text-site-red'
                            "
                        >
                            <AppIcon
                                :name="i === 0 ? 'flag' : 'explore'"
                                :size="17"
                            />
                        </span>
                        <p
                            class="text-[11px] leading-[17px] font-bold tracking-wider uppercase"
                            :class="
                                i === 0 ? 'text-[#ff9ca2]' : 'text-site-red'
                            "
                        >
                            {{ card.eyebrow }}
                        </p>
                    </div>

                    <h3
                        class="relative mt-5 text-[24px] leading-[1.18] font-bold whitespace-pre-line sm:mt-6 sm:text-[32px] sm:leading-[38px]"
                        :class="i === 0 ? 'text-white' : 'text-site-ink'"
                    >
                        {{ card.title }}
                    </h3>
                    <span
                        class="mt-4 block h-0.5 w-12 rounded-full bg-site-red"
                        aria-hidden="true"
                    />
                    <p
                        v-if="card.text"
                        class="relative mt-5 text-[15px] leading-[1.7] sm:text-[16px]"
                        :class="i === 0 ? 'text-white/85' : 'text-site-ink/85'"
                    >
                        {{ card.text }}
                    </p>
                    <p
                        v-if="card.text2"
                        class="relative mt-3.5 text-[14px] leading-[1.7] sm:text-[15px]"
                        :class="
                            i === 0 ? 'text-[#d5d5d9]/90' : 'text-site-muted'
                        "
                    >
                        {{ card.text2 }}
                    </p>
                </article>
            </div>

            <ul
                v-if="data.values.length"
                class="mt-6 grid grid-cols-2 gap-3 lg:mt-8 lg:grid-cols-4 lg:gap-4"
            >
                <li
                    v-for="(v, i) in data.values"
                    :key="i"
                    class="flex items-center gap-3 rounded-[16px] border px-4 py-4 text-[11px] leading-4 font-bold tracking-wider uppercase transition-colors sm:px-5 sm:text-[12px]"
                    :class="
                        dark
                            ? 'border-white/12 bg-white/[0.05] text-white hover:border-site-coral/50 hover:bg-white/[0.09]'
                            : 'border-site-line bg-site-surface text-site-ink hover:border-site-red/40'
                    "
                >
                    <span
                        class="grid size-8 shrink-0 place-items-center rounded-lg"
                        :class="
                            dark
                                ? 'bg-site-red/25 text-[#ff9ca2]'
                                : 'bg-site-red/10 text-site-red'
                        "
                    >
                        <AppIcon
                            :name="valueIcons[i % valueIcons.length]"
                            :size="17"
                        />
                    </span>
                    <span class="min-w-0 leading-snug">{{ v.label }}</span>
                </li>
            </ul>
        </div>
    </div>
</template>
