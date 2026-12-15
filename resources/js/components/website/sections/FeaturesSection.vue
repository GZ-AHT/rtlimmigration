<script setup lang="ts">
import SectionHeading from '@/components/website/SectionHeading.vue';
import { vScrollAnim } from '@/lib/scrollAnimation';

/** About "Company credentials" and service steps: modern numbered cards. */
defineProps<{
    data: {
        eyebrow: string;
        title: string;
        description: string;
        items: { title: string; text: string }[];
    };
    dark?: boolean;
    background?: string;
}>();
</script>

<template>
    <div class="site-container">
        <SectionHeading
            :eyebrow="data.eyebrow"
            :title="data.title"
            :description="data.description"
            :dark="dark"
            class="[&_h2]:sm:text-[38px] [&_h2]:sm:leading-[1.18] [&_h2]:sm:tracking-[-0.02em]"
        />
        <ul
            class="-mx-4 mt-8 no-scrollbar flex snap-x snap-mandatory scroll-px-4 gap-4 overflow-x-auto px-4 pt-1 pb-4 sm:-mx-6 sm:scroll-px-6 sm:gap-5 sm:px-6 md:mx-0 md:grid md:grid-cols-2 md:overflow-visible md:px-0 md:pt-0 md:pb-0 lg:mt-11 lg:grid-cols-3 lg:gap-6"
        >
            <li
                v-for="(item, i) in data.items"
                :key="i"
                v-scroll-anim="{ role: 'body', index: i }"
                class="flex w-[82vw] max-w-[340px] shrink-0 snap-start flex-col rounded-[18px] border p-6 transition-all duration-200 hover:-translate-y-0.5 sm:w-[60vw] sm:p-7 md:w-auto md:max-w-none lg:min-h-[188px]"
                :class="
                    dark
                        ? 'border-white/10 bg-site-panel hover:shadow-[0_16px_36px_-20px_rgba(0,0,0,0.45)]'
                        : background === 'blush' || background === 'sand'
                          ? 'border-site-line/80 bg-white hover:shadow-[0_16px_36px_-20px_rgba(15,23,42,0.2)]'
                          : 'border-site-red/10 bg-site-blush-bg hover:shadow-[0_16px_36px_-20px_rgba(15,23,42,0.16)]'
                "
            >
                <span
                    class="grid size-9 place-items-center rounded-full text-[13px] font-bold"
                    :class="
                        dark
                            ? 'bg-site-red/20 text-site-coral'
                            : 'bg-site-red/10 text-site-red'
                    "
                >
                    {{ String(i + 1).padStart(2, '0') }}
                </span>
                <h3
                    class="mt-5 text-[18px] leading-[1.3] font-bold sm:text-[19px]"
                    :class="dark ? 'text-white' : 'text-site-ink'"
                >
                    {{ item.title }}
                </h3>
                <p
                    class="mt-2.5 text-[14px] leading-[1.65] whitespace-pre-line"
                    :class="dark ? 'text-site-on-dark' : 'text-site-muted'"
                >
                    {{ item.text }}
                </p>
            </li>
        </ul>
    </div>
</template>
