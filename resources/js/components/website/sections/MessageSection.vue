<script setup lang="ts">
import { computed } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import SiteButton from '@/components/website/SiteButton.vue';
import SiteImg from '@/components/website/SiteImg.vue';
import type { LinkValue, SiteImage } from '@/types/website';

/** About "Leadership message": editorial portrait with signature highlight banner and CTA. */
const props = defineProps<{
    data: {
        image: SiteImage | null;
        eyebrow: string;
        title: string;
        description: string;
        text: string;
        highlight: string;
        detail: string;
        button: LinkValue;
    };
    dark?: boolean;
}>();

const detailItems = computed(() =>
    props.data.detail
        ? props.data.detail
              .split(/\s*[/|·]\s*/)
              .map((s) => s.trim())
              .filter(Boolean)
        : [],
);
</script>

<template>
    <div
        class="site-container grid grid-cols-1 items-center gap-10 lg:grid-cols-[minmax(0,390px)_minmax(0,1fr)] lg:gap-14 xl:grid-cols-[430px_minmax(0,1fr)] xl:gap-20"
    >
        <div
            v-if="data.image"
            class="relative mx-auto w-full max-w-[440px] lg:max-w-none"
        >
            <div
                class="pointer-events-none absolute -top-3 -left-3 hidden h-full w-full rounded-[24px] border-2 border-site-red/20 sm:block"
                aria-hidden="true"
            />
            <div
                class="relative overflow-hidden rounded-[24px] shadow-[0_26px_60px_-26px_rgba(15,23,42,0.34)] ring-1"
                :class="dark ? 'ring-white/15' : 'ring-black/5'"
            >
                <SiteImg
                    :image="data.image"
                    class="aspect-[4/3] w-full object-cover sm:aspect-square lg:aspect-[4/5]"
                />
                <div
                    class="pointer-events-none absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-site-ink/35 to-transparent"
                    aria-hidden="true"
                />
            </div>
            <span
                class="pointer-events-none absolute right-6 -bottom-1.5 hidden h-1.5 w-24 rounded-full bg-site-red sm:block"
                aria-hidden="true"
            />
        </div>

        <div class="relative min-w-0" :class="!data.image && 'lg:col-span-2'">
            <p v-if="data.eyebrow" class="site-eyebrow">
                {{ data.eyebrow }}
            </p>
            <h2
                class="site-title mt-4 whitespace-pre-line sm:text-[40px] sm:leading-[1.15] sm:tracking-[-0.025em]"
                :class="dark ? 'text-white' : 'text-site-ink'"
            >
                {{ data.title }}
            </h2>

            <div class="mt-6 border-l-2 border-site-red/80 pl-4 sm:pl-5">
                <p
                    v-if="data.description"
                    class="max-w-[700px] text-[16px] leading-[1.7] font-medium sm:text-[18px]"
                    :class="dark ? 'text-white/90' : 'text-site-ink'"
                >
                    {{ data.description }}
                </p>
                <p
                    v-if="data.text"
                    class="mt-3.5 max-w-[700px] text-[15px] leading-[1.75] sm:text-[16px]"
                    :class="dark ? 'text-site-on-dark' : 'text-site-muted'"
                >
                    {{ data.text }}
                </p>
            </div>

            <div
                v-if="data.highlight || detailItems.length"
                class="relative mt-7 overflow-hidden rounded-[20px] border p-6 sm:p-7"
                :class="
                    dark
                        ? 'border-white/12 bg-white/[0.05]'
                        : 'border-site-navy bg-site-navy text-white shadow-[0_22px_50px_-26px_rgba(15,23,42,0.45)]'
                "
            >
                <div
                    class="pointer-events-none absolute -top-12 -right-12 size-36 rounded-full bg-site-red/20 blur-2xl"
                    aria-hidden="true"
                />
                <div
                    v-if="data.highlight"
                    class="relative flex items-center gap-3"
                >
                    <span
                        class="grid size-9 shrink-0 place-items-center rounded-xl bg-site-red text-white shadow-sm"
                    >
                        <AppIcon name="workspace_premium" :size="19" />
                    </span>
                    <p
                        class="text-[18px] leading-6 font-bold text-white sm:text-[21px]"
                    >
                        {{ data.highlight }}
                    </p>
                </div>
                <ul
                    v-if="detailItems.length"
                    class="relative mt-4 flex flex-wrap gap-2"
                >
                    <li
                        v-for="(item, i) in detailItems"
                        :key="i"
                        class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[12px] font-medium text-white/90"
                    >
                        <span
                            class="size-1.5 rounded-full bg-site-coral"
                            aria-hidden="true"
                        />
                        <span>{{ item }}</span>
                    </li>
                </ul>
            </div>

            <div v-if="data.button.url" class="mt-7">
                <SiteButton
                    :href="data.button.url"
                    :variant="dark ? 'light' : 'primary'"
                    arrow="→"
                    class="h-[52px] w-full sm:w-auto sm:min-w-[224px]"
                    >{{ data.button.label }}</SiteButton
                >
            </div>
        </div>
    </div>
</template>
