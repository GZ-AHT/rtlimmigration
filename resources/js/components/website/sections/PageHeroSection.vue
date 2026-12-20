<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, inject } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import SiteButton from '@/components/website/SiteButton.vue';
import SiteImg from '@/components/website/SiteImg.vue';
import type { LinkValue, SiteImage } from '@/types/website';

/**
 * Editorial inner-page hero: breadcrumb, eyebrow pill, expressive display
 * headline, description, primary/secondary CTA buttons (or signature footnote)
 * and framed layered photo.
 */
const props = defineProps<{
    data: {
        eyebrow: string;
        title: string;
        description: string;
        button: LinkValue;
        footnote: LinkValue | string | null;
        image: SiteImage | null;
    };
    dark?: boolean;
}>();

const pageTitle = inject<string>('pageTitle', '');
const secondary = computed<LinkValue>(() =>
    typeof props.data.footnote === 'string'
        ? { label: props.data.footnote, url: '' }
        : (props.data.footnote ?? { label: '', url: '' }),
);
</script>

<template>
    <div class="relative overflow-hidden">
        <!-- Subtle ambient accents to add depth without visual noise -->
        <div
            class="pointer-events-none absolute -top-24 -right-24 size-[360px] rounded-full bg-site-red/10 blur-3xl"
            aria-hidden="true"
        />
        <div
            class="pointer-events-none absolute -bottom-28 left-1/3 size-[280px] rounded-full bg-site-coral/10 blur-3xl"
            aria-hidden="true"
        />

        <div
            class="relative site-container grid items-center gap-8 pt-6 pb-12 sm:gap-10 sm:pt-9 sm:pb-14 lg:pt-12"
            :class="
                data.image
                    ? 'lg:min-h-[560px] lg:grid-cols-[minmax(0,1fr)_390px] lg:gap-14 lg:pb-16 xl:grid-cols-[minmax(0,1fr)_430px] xl:gap-16'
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
                    class="mt-6 inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-[11px] leading-4 font-bold tracking-wider uppercase shadow-xs backdrop-blur-xs lg:mt-7"
                    :class="
                        dark
                            ? 'bg-white/10 text-site-coral ring-1 ring-white/15'
                            : 'bg-white/90 text-site-red ring-1 ring-site-red/15'
                    "
                >
                    <span
                        class="size-1.5 shrink-0 rounded-full bg-current"
                        aria-hidden="true"
                    />
                    {{ data.eyebrow }}
                </p>

                <h1
                    class="mt-5 text-[34px] leading-[1.1] font-bold tracking-[-0.03em] break-words whitespace-pre-line sm:text-[48px] lg:mt-6 lg:text-[62px] lg:leading-[1.06]"
                    :class="dark ? 'text-white' : 'text-site-ink'"
                >
                    {{ data.title }}
                </h1>

                <p
                    v-if="data.description"
                    class="mt-5 max-w-[630px] border-l-2 border-site-red/75 pl-4 text-[16px] leading-[1.65] sm:pl-5 sm:text-[18px] lg:mt-6 lg:text-[19px] lg:leading-[1.65]"
                    :class="dark ? 'text-white/85' : 'text-site-muted'"
                >
                    {{ data.description }}
                </p>

                <div
                    v-if="data.button.url || secondary.label"
                    class="mt-7 flex flex-col items-start gap-4 sm:flex-row sm:flex-wrap sm:items-center sm:gap-5 lg:mt-9"
                >
                    <SiteButton
                        v-if="data.button.url"
                        :href="data.button.url"
                        :variant="dark ? 'light' : 'primary'"
                        :arrow="data.button.url.startsWith('#') ? '↓' : '↗'"
                        class="h-[52px] w-full rounded-site-btn sm:w-auto sm:min-w-[214px]"
                        >{{ data.button.label }}</SiteButton
                    >
                    <SiteButton
                        v-if="secondary.url && secondary.label"
                        :href="secondary.url"
                        :variant="dark ? 'outline-light' : 'outline'"
                        :arrow="secondary.url.startsWith('#') ? '↓' : '↗'"
                        class="h-[52px] w-full rounded-site-btn sm:w-auto sm:min-w-[214px]"
                        >{{ secondary.label }}</SiteButton
                    >
                    <p
                        v-else-if="secondary.label"
                        class="inline-flex items-center gap-2 rounded-full border px-3.5 py-2 text-[11px] leading-4 font-bold tracking-wider uppercase"
                        :class="
                            dark
                                ? 'border-white/15 bg-white/10 text-white/85'
                                : 'border-site-line bg-white/80 text-site-ink shadow-xs'
                        "
                    >
                        <AppIcon
                            name="verified"
                            :size="15"
                            class="text-site-red"
                        />
                        <span>{{ secondary.label }}</span>
                    </p>
                </div>
            </div>

            <div
                v-if="data.image"
                class="relative mx-auto w-full max-w-[460px] lg:max-w-none"
            >
                <!-- Architectural offset frame behind portrait -->
                <div
                    class="pointer-events-none absolute -right-3 -bottom-3 hidden h-full w-full rounded-[24px] border-2 border-site-red/20 sm:block"
                    aria-hidden="true"
                />
                <div
                    class="relative overflow-hidden rounded-[24px] shadow-[0_28px_70px_-28px_rgba(15,23,42,0.38)] ring-1"
                    :class="dark ? 'ring-white/15' : 'ring-black/5'"
                >
                    <SiteImg
                        :image="data.image"
                        eager
                        class="aspect-[4/3] w-full object-cover sm:aspect-[16/10] lg:aspect-[4/5]"
                    />
                    <div
                        class="pointer-events-none absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-site-ink/35 to-transparent"
                        aria-hidden="true"
                    />
                </div>
                <span
                    class="pointer-events-none absolute top-8 -left-1.5 hidden h-24 w-1.5 rounded-full bg-site-red lg:block"
                    aria-hidden="true"
                />
            </div>
        </div>
    </div>
</template>
