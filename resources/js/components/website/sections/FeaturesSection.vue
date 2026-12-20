<script setup lang="ts">
import AppIcon from '@/components/panel/AppIcon.vue';
import SectionHeading from '@/components/website/SectionHeading.vue';
import { vScrollAnim } from '@/lib/scrollAnimation';

/** About "Company credentials" and service steps: modern elevated numbered cards. */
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

const featureIcons = [
    'verified',
    'workspace_premium',
    'handshake',
    'shield',
    'fact_check',
    'trending_up',
];
</script>

<template>
    <div class="site-container">
        <div
            class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between lg:gap-12"
        >
            <SectionHeading
                :eyebrow="data.eyebrow"
                :title="data.title"
                :dark="dark"
                class="[&_h2]:sm:text-[38px] [&_h2]:sm:leading-[1.16] [&_h2]:sm:tracking-[-0.025em]"
            />
            <p
                v-if="data.description"
                class="max-w-[440px] text-[15px] leading-[1.65] sm:text-[16px]"
                :class="dark ? 'text-site-on-dark' : 'text-site-muted'"
            >
                {{ data.description }}
            </p>
        </div>

        <ul
            class="-mx-4 mt-8 no-scrollbar flex snap-x snap-mandatory scroll-px-4 gap-4 overflow-x-auto px-4 pt-1 pb-4 sm:-mx-6 sm:scroll-px-6 sm:gap-5 sm:px-6 md:mx-0 md:grid md:grid-cols-2 md:overflow-visible md:px-0 md:pt-0 md:pb-0 lg:mt-11 lg:grid-cols-3 lg:gap-6"
        >
            <li
                v-for="(item, i) in data.items"
                :key="i"
                v-scroll-anim="{ role: 'body', index: i }"
                class="group relative flex w-[82vw] max-w-[340px] shrink-0 snap-start flex-col overflow-hidden rounded-[22px] border p-6 transition-all duration-200 hover:-translate-y-1 sm:w-[60vw] sm:p-7 md:w-auto md:max-w-none lg:min-h-[210px]"
                :class="
                    dark
                        ? 'border-white/10 bg-site-panel hover:border-site-coral/35 hover:shadow-[0_20px_44px_-22px_rgba(0,0,0,0.5)]'
                        : background === 'blush' || background === 'sand'
                          ? 'border-site-line/80 bg-white hover:border-site-red/30 hover:shadow-[0_20px_44px_-22px_rgba(15,23,42,0.18)]'
                          : 'border-site-line/80 bg-gradient-to-b from-white to-site-blush-bg/65 hover:border-site-red/30 hover:shadow-[0_20px_44px_-22px_rgba(15,23,42,0.16)]'
                "
            >
                <span
                    class="pointer-events-none absolute inset-x-0 top-0 h-[3px] origin-left scale-x-0 bg-gradient-to-r from-site-red to-site-coral transition-transform duration-300 group-hover:scale-x-100"
                    aria-hidden="true"
                />
                <div class="flex items-center justify-between gap-3">
                    <span
                        class="grid size-10 place-items-center rounded-xl text-[13px] font-bold transition-colors"
                        :class="
                            dark
                                ? 'bg-site-red/20 text-site-coral'
                                : 'bg-site-red/10 text-site-red group-hover:bg-site-red group-hover:text-white'
                        "
                    >
                        {{ String(i + 1).padStart(2, '0') }}
                    </span>
                    <span
                        class="grid size-9 place-items-center rounded-full border transition-colors"
                        :class="
                            dark
                                ? 'border-white/10 bg-white/5 text-white/60 group-hover:text-site-coral'
                                : 'border-site-line bg-site-sand/60 text-site-muted group-hover:border-site-red/20 group-hover:text-site-red'
                        "
                    >
                        <AppIcon
                            :name="featureIcons[i % featureIcons.length]"
                            :size="18"
                        />
                    </span>
                </div>
                <h3
                    class="mt-6 text-[19px] leading-[1.3] font-bold sm:text-[20px]"
                    :class="dark ? 'text-white' : 'text-site-ink'"
                >
                    {{ item.title }}
                </h3>
                <p
                    class="mt-2.5 text-[14px] leading-[1.68] whitespace-pre-line sm:text-[15px]"
                    :class="dark ? 'text-site-on-dark' : 'text-site-muted'"
                >
                    {{ item.text }}
                </p>
            </li>
        </ul>
    </div>
</template>
