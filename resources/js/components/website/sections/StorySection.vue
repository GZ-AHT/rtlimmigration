<script setup lang="ts">
import AppIcon from '@/components/panel/AppIcon.vue';
import SectionHeading from '@/components/website/SectionHeading.vue';
import { vScrollAnim } from '@/lib/scrollAnimation';

/** About "Company story": editorial manifesto beside a connected milestone pathway card. */
defineProps<{
    data: {
        eyebrow: string;
        title: string;
        description: string;
        text: string;
        list_title: string;
        items: { title: string; text: string }[];
    };
    dark?: boolean;
}>();

const stepIcons = ['school', 'public', 'diversity_3', 'work'];
</script>

<template>
    <div
        class="site-container grid grid-cols-1 items-start gap-10 lg:grid-cols-[minmax(0,1.02fr)_minmax(0,1fr)] lg:gap-16"
    >
        <div class="min-w-0 lg:sticky lg:top-32">
            <SectionHeading
                :eyebrow="data.eyebrow"
                :title="data.title"
                :dark="dark"
                class="[&_h2]:sm:text-[40px] [&_h2]:sm:leading-[1.14] [&_h2]:sm:tracking-[-0.025em]"
            />
            <p
                v-if="data.description"
                class="mt-6 border-l-2 border-site-red pl-4 text-[16px] leading-[1.7] font-medium sm:pl-5 sm:text-[18px]"
                :class="dark ? 'text-white/90' : 'text-site-ink'"
            >
                {{ data.description }}
            </p>
            <p
                v-if="data.text"
                class="mt-5 text-[15px] leading-[1.75] sm:text-[16px]"
                :class="dark ? 'text-site-on-dark' : 'text-site-muted'"
            >
                {{ data.text }}
            </p>
        </div>

        <div
            class="relative min-w-0 overflow-hidden rounded-[24px] border p-6 shadow-[0_24px_64px_-32px_rgba(15,23,42,0.2)] sm:p-8 lg:p-9"
            :class="
                dark
                    ? 'border-white/10 bg-site-panel'
                    : 'border-site-line bg-white'
            "
        >
            <div
                class="pointer-events-none absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-site-red via-site-coral to-transparent"
                aria-hidden="true"
            />
            <div class="flex items-center justify-between gap-4">
                <h3
                    v-if="data.list_title"
                    class="text-[20px] leading-[1.3] font-bold sm:text-[22px]"
                    :class="dark ? 'text-white' : 'text-site-ink'"
                >
                    {{ data.list_title }}
                </h3>
                <span
                    class="shrink-0 rounded-full px-3 py-1 text-[11px] font-bold tracking-wider uppercase"
                    :class="
                        dark
                            ? 'bg-white/10 text-site-coral'
                            : 'bg-site-blush-bg text-site-red'
                    "
                >
                    {{ String(data.items.length).padStart(2, '0') }} Focus
                </span>
            </div>

            <ol class="relative mt-6 space-y-3 sm:space-y-4">
                <li
                    v-for="(item, i) in data.items"
                    :key="i"
                    v-scroll-anim="{ role: 'body', index: i }"
                    class="group relative flex items-start gap-4 rounded-[16px] border p-4 transition-all duration-200 hover:-translate-y-0.5 sm:p-4.5"
                    :class="
                        dark
                            ? 'border-white/10 bg-white/[0.03] hover:border-site-coral/40 hover:bg-white/[0.06]'
                            : 'border-site-line/70 bg-site-surface/55 hover:border-site-red/30 hover:bg-site-blush-bg/55 hover:shadow-sm'
                    "
                >
                    <div class="relative flex flex-col items-center">
                        <span
                            class="grid size-10 shrink-0 place-items-center rounded-xl text-white shadow-xs transition-transform duration-200 group-hover:scale-105"
                            :class="
                                dark
                                    ? 'bg-site-red/85'
                                    : 'bg-site-navy group-hover:bg-site-red'
                            "
                        >
                            <AppIcon
                                :name="stepIcons[i % stepIcons.length]"
                                :size="19"
                            />
                        </span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <span
                                class="text-[16px] leading-6 font-bold sm:text-[17px]"
                                :class="dark ? 'text-white' : 'text-site-ink'"
                            >
                                {{ item.title }}
                            </span>
                            <span
                                class="text-[11px] font-bold tracking-wider"
                                :class="
                                    dark
                                        ? 'text-site-coral/80'
                                        : 'text-site-red/75'
                                "
                            >
                                {{ String(i + 1).padStart(2, '0') }}
                            </span>
                        </div>
                        <span
                            class="mt-1 block text-[14px] leading-6"
                            :class="
                                dark ? 'text-site-on-dark' : 'text-site-muted'
                            "
                        >
                            {{ item.text }}
                        </span>
                    </div>
                </li>
            </ol>
        </div>
    </div>
</template>
