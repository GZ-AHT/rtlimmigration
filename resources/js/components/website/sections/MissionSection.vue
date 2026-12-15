<script setup lang="ts">
import SectionHeading from '@/components/website/SectionHeading.vue';
import { vScrollAnim } from '@/lib/scrollAnimation';

/** About "Mission and vision": mission & vision panels followed by core value pills. */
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
</script>

<template>
    <div class="site-container">
        <SectionHeading
            :eyebrow="data.eyebrow"
            :title="data.title"
            :dark="dark"
            class="[&_h2]:mt-[14px] [&_h2]:sm:text-[40px] [&_h2]:sm:leading-[1.18] [&_h2]:sm:tracking-[-0.02em]"
            :class="dark && '[&>p:first-child]:text-[#ff9ca2]'"
        />

        <div
            class="-mx-4 mt-8 no-scrollbar flex snap-x snap-mandatory scroll-px-4 gap-4 overflow-x-auto px-4 pt-1 pb-4 sm:-mx-6 sm:scroll-px-6 sm:gap-6 sm:px-6 md:mx-0 md:grid md:grid-cols-2 md:overflow-visible md:px-0 md:pt-0 md:pb-0 lg:mt-10"
        >
            <article
                v-for="(card, i) in data.cards"
                :key="i"
                v-scroll-anim="{ role: 'body', index: i }"
                class="flex w-[86vw] max-w-[400px] shrink-0 snap-start flex-col rounded-[20px] border p-6 sm:w-[70vw] sm:p-8 md:w-auto md:max-w-none lg:min-h-[380px] lg:p-9"
                :class="
                    i === 0
                        ? 'border-white/10 bg-site-panel'
                        : 'border-site-red/10 bg-site-blush-panel'
                "
            >
                <p
                    class="text-[11px] leading-[17px] font-bold tracking-wider uppercase"
                    :class="i === 0 ? 'text-[#ff9ca2]' : 'text-site-red'"
                >
                    {{ card.eyebrow }}
                </p>
                <h3
                    class="mt-4 text-[24px] leading-[1.18] font-bold whitespace-pre-line sm:mt-5 sm:text-[32px] sm:leading-[38px]"
                    :class="i === 0 ? 'text-white' : 'text-site-ink'"
                >
                    {{ card.title }}
                </h3>
                <p
                    v-if="card.text"
                    class="mt-4 text-[15px] leading-[1.65] sm:mt-5 sm:text-[16px]"
                    :class="i === 0 ? 'text-[#d5d5d9]' : 'text-site-muted'"
                >
                    {{ card.text }}
                </p>
                <p
                    v-if="card.text2"
                    class="mt-3 text-[14px] leading-[1.65] sm:text-[15px]"
                    :class="i === 0 ? 'text-[#d5d5d9]/90' : 'text-site-muted'"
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
                class="flex items-center gap-2.5 rounded-[14px] border px-4 py-3.5 text-[11px] leading-4 font-bold tracking-wider uppercase sm:text-[12px]"
                :class="
                    dark
                        ? 'border-white/10 bg-white/5 text-white'
                        : 'border-site-line bg-site-surface text-site-ink'
                "
            >
                <span
                    class="size-2 shrink-0 rounded-full bg-site-red"
                    aria-hidden="true"
                />
                <span>{{ v.label }}</span>
            </li>
        </ul>
    </div>
</template>
