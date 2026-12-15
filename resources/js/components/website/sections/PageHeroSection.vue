<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { inject } from 'vue';
import SiteButton from '@/components/website/SiteButton.vue';
import SiteImg from '@/components/website/SiteImg.vue';
import type { LinkValue, SiteImage } from '@/types/website';

/**
 * About / inner page hero: breadcrumb, eyebrow badge, large editorial title,
 * description, primary CTA and framed portrait/banner media on the right.
 */
defineProps<{
    data: {
        eyebrow: string;
        title: string;
        description: string;
        button: LinkValue;
        footnote: string;
        image: SiteImage | null;
    };
    dark?: boolean;
}>();

const pageTitle = inject<string>('pageTitle', '');
</script>

<template>
    <div class="relative overflow-hidden">
        <div
            class="relative site-container grid items-center gap-8 pt-6 pb-10 sm:gap-10 sm:pt-8 sm:pb-12 lg:pt-12"
            :class="
                data.image
                    ? 'lg:min-h-[540px] lg:grid-cols-[minmax(0,1fr)_380px] lg:gap-14 lg:pb-14 xl:grid-cols-[minmax(0,1fr)_400px] xl:gap-16'
                    : 'lg:pb-16'
            "
        >
            <div class="min-w-0">
                <nav aria-label="Breadcrumb">
                    <ol
                        class="flex flex-wrap items-center gap-2 text-[11px] leading-[17px] font-semibold tracking-wider uppercase"
                        :class="dark ? 'text-white/75' : 'text-site-muted'"
                    >
                        <li>
                            <Link
                                href="/"
                                class="transition-colors"
                                :class="
                                    dark
                                        ? 'hover:text-white'
                                        : 'hover:text-site-red'
                                "
                                >Home</Link
                            >
                        </li>
                        <li aria-hidden="true">/</li>
                        <li
                            aria-current="page"
                            :class="dark ? 'text-white' : 'text-site-ink'"
                        >
                            {{ pageTitle }}
                        </li>
                    </ol>
                </nav>

                <p
                    v-if="data.eyebrow"
                    class="mt-6 inline-flex items-center gap-2 rounded-full px-3.5 py-1.5 text-[11px] leading-4 font-bold tracking-wider uppercase lg:mt-7"
                    :class="
                        dark
                            ? 'bg-white/10 text-site-coral'
                            : 'bg-white/80 text-site-red ring-1 ring-site-red/15'
                    "
                >
                    <span
                        class="size-1.5 shrink-0 rounded-full bg-current"
                        aria-hidden="true"
                    />
                    {{ data.eyebrow }}
                </p>

                <h1
                    class="mt-4 text-[32px] leading-[1.12] font-bold tracking-[-0.03em] break-words whitespace-pre-line sm:text-[46px] lg:mt-5 lg:text-[60px] lg:leading-[1.08]"
                    :class="dark ? 'text-white' : 'text-site-ink'"
                >
                    {{ data.title }}
                </h1>

                <p
                    v-if="data.description"
                    class="mt-5 max-w-[650px] text-[16px] leading-[1.65] sm:text-[18px] lg:mt-6 lg:text-[20px] lg:leading-[1.6]"
                    :class="dark ? 'text-white/85' : 'text-site-muted'"
                >
                    {{ data.description }}
                </p>

                <div
                    v-if="data.button.url || data.footnote"
                    class="mt-7 flex flex-col items-start gap-4 sm:flex-row sm:flex-wrap sm:items-center sm:gap-6 lg:mt-9"
                >
                    <SiteButton
                        v-if="data.button.url"
                        :href="data.button.url"
                        :variant="dark ? 'light' : 'primary'"
                        :arrow="data.button.url.startsWith('#') ? '↓' : '↗'"
                        class="h-[52px] w-full rounded-site-btn sm:w-auto sm:min-w-[208px]"
                        >{{ data.button.label }}</SiteButton
                    >
                    <p
                        v-if="data.footnote"
                        class="text-[11px] leading-4 font-semibold tracking-wider uppercase"
                        :class="dark ? 'text-white/75' : 'text-site-muted'"
                    >
                        {{ data.footnote }}
                    </p>
                </div>
            </div>

            <div
                v-if="data.image"
                class="relative mx-auto w-full max-w-[460px] lg:max-w-none"
            >
                <div
                    class="overflow-hidden rounded-[20px] shadow-[0_24px_60px_-28px_rgba(15,23,42,0.3)] ring-1"
                    :class="dark ? 'ring-white/15' : 'ring-black/5'"
                >
                    <SiteImg
                        :image="data.image"
                        eager
                        class="aspect-[4/3] w-full object-cover sm:aspect-[16/10] lg:aspect-[4/5]"
                    />
                </div>
                <span
                    class="pointer-events-none absolute top-6 right-0 hidden h-28 w-1.5 rounded-l-full bg-site-red lg:block"
                    aria-hidden="true"
                />
            </div>
        </div>
    </div>
</template>
