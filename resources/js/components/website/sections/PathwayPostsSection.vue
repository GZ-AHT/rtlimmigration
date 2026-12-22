<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import BannerMedia from '@/components/website/BannerMedia.vue';
import { overlayStyle } from '@/components/website/banner';
import { flag } from '@/lib/flag';
import SiteArrow from '@/components/website/SiteArrow.vue';
import SiteImg from '@/components/website/SiteImg.vue';
import SitePagination from '@/components/website/SitePagination.vue';
import PathwayGridSkeleton from '@/components/website/skeletons/PathwayGridSkeleton.vue';
import type { Pagination, PathwayCard, SiteImage } from '@/types/website';

/**
 * The Pathways page: a banner with a background photo whose title is the
 * category the finder searched (Student visa, Schooling visa…), then the
 * matching pathway articles. Each article opens its own page.
 */
const props = defineProps<{
    data: {
        eyebrow: string;
        title: string;
        description: string;
        image: SiteImage | null;
        overlay_opacity: number;
        empty_text: string;
    };
    records: {
        items: PathwayCard[];
        pagination: Pagination;
        categories: { name: string; slug: string }[];
        category: { name: string; slug: string } | null;
        destination: { name: string; iso2: string } | null;
        filters: { category: string; country: string; level: string };
        countries: { value: string; label: string }[];
        levels: { value: string; label: string }[];
    } | null;
}>();

const loadingPage = ref(false);
const overlay = computed(() =>
    overlayStyle({
        overlay: 'solid',
        overlay_opacity: props.data.overlay_opacity,
    }),
);
const title = computed(
    () => props.records?.category?.name || props.data.title || 'Pathways',
);

/** The study level searched, shown beside the category on the destination card. */
const level = computed(
    () =>
        props.records?.levels.find(
            (l) => l.value === props.records?.filters.level,
        )?.label,
);
</script>

<template>
    <div>
        <BannerMedia
            :image="data.image"
            :video="null"
            media-type="image"
            eager
            class="isolate"
        >
            <div
                v-if="overlay"
                class="absolute inset-0"
                :style="overlay"
                aria-hidden="true"
            />
            <div
                class="relative site-container flex flex-col gap-8 py-16 max-sm:gap-6 max-sm:py-12 lg:flex-row lg:items-center lg:justify-between lg:py-[88px]"
            >
                <div>
                    <nav aria-label="Breadcrumb">
                        <ol
                            class="mb-6 flex flex-wrap items-center gap-2 text-[13px] text-white/80 max-sm:mb-4"
                        >
                            <li>
                                <Link href="/" class="hover:text-white"
                                    >Home</Link
                                >
                            </li>
                            <li aria-hidden="true">/</li>
                            <li v-if="records?.category">
                                <Link
                                    href="/pathways"
                                    class="hover:text-white"
                                    >{{ data.title || 'Pathways' }}</Link
                                >
                            </li>
                            <li v-if="records?.category" aria-hidden="true">
                                /
                            </li>
                            <li
                                class="font-semibold text-white"
                                aria-current="page"
                            >
                                {{ title }}
                            </li>
                        </ol>
                    </nav>
                    <p
                        class="text-[12px] leading-[15px] font-semibold tracking-[1.2px] text-white uppercase"
                    >
                        {{ data.eyebrow || 'Pathways' }}
                    </p>
                    <h1
                        class="mt-4 text-[40px] leading-[1.05] font-bold tracking-[-0.03em] text-white max-sm:text-[32px] sm:text-[56px]"
                    >
                        {{ title }}
                    </h1>
                    <p
                        v-if="data.description"
                        class="mt-5 max-w-[620px] text-[16px] leading-[1.6] text-white/90 max-sm:text-[15px]"
                    >
                        {{ data.description }}
                    </p>
                </div>
                <aside
                    v-if="records?.destination"
                    class="w-full shrink-0 overflow-hidden rounded-[20px] bg-white shadow-[0_24px_60px_rgba(0,0,0,0.35)] sm:max-w-[380px] lg:w-[360px]"
                    aria-label="Your search"
                >
                    <div class="h-1.5 bg-site-red" aria-hidden="true" />
                    <div class="flex items-center gap-4 p-6 max-sm:p-5">
                        <span
                            class="grid size-[72px] shrink-0 place-items-center rounded-full bg-site-sand text-[40px] leading-none ring-1 ring-site-line max-sm:size-16 max-sm:text-[34px]"
                            aria-hidden="true"
                            >{{ flag(records.destination.iso2) }}</span
                        >
                        <div class="min-w-0">
                            <p
                                class="text-[11px] font-semibold tracking-[1.2px] text-site-red uppercase"
                            >
                                Your destination
                            </p>
                            <p
                                class="mt-1.5 text-[26px] leading-[1.15] font-bold tracking-[-0.02em] text-site-ink max-sm:text-[22px]"
                            >
                                {{ records.destination.name }}
                            </p>
                        </div>
                    </div>
                    <dl
                        class="mx-6 flex divide-x divide-site-line border-t border-site-line py-4 max-sm:mx-5"
                    >
                        <div class="flex-1 pr-4">
                            <dt
                                class="text-[11px] font-semibold text-site-muted uppercase"
                            >
                                Visa type
                            </dt>
                            <dd
                                class="mt-1 text-[15px] font-semibold text-site-ink"
                            >
                                {{ title }}
                            </dd>
                        </div>
                        <div v-if="level" class="flex-1 pl-4">
                            <dt
                                class="text-[11px] font-semibold text-site-muted uppercase"
                            >
                                Study level
                            </dt>
                            <dd
                                class="mt-1 text-[15px] font-semibold text-site-ink"
                            >
                                {{ level }}
                            </dd>
                        </div>
                    </dl>
                </aside>
            </div>
        </BannerMedia>

        <div v-if="records" class="site-container py-10 max-sm:py-8 lg:py-14">
            <PathwayGridSkeleton
                v-if="loadingPage"
                :count="records.items.length || 6"
            />
            <p
                v-else-if="records.items.length === 0"
                class="rounded-[16px] bg-site-sand px-6 py-10 text-center text-[15px] text-site-muted"
            >
                {{
                    data.empty_text ||
                    'No pathway articles match yet. Try another category or destination.'
                }}
            </p>

            <div
                v-else
                class="grid gap-6 max-sm:gap-4 sm:grid-cols-2 lg:grid-cols-3"
            >
                <article
                    v-for="post in records.items"
                    :key="post.id"
                    data-fx="card"
                    class="group relative flex h-full flex-col rounded-[20px] bg-site-sand p-3 transition-shadow hover:shadow-[0_12px_30px_rgba(0,0,0,0.1)]"
                >
                    <SiteImg
                        v-if="post.image"
                        :image="post.image"
                        alt=""
                        class="h-[190px] w-full rounded-[12px] max-sm:h-[150px]"
                    />
                    <div
                        v-else
                        class="grid h-[190px] w-full place-items-center rounded-[12px] bg-site-blush-panel text-[40px] font-bold text-site-red/40 max-sm:h-[150px]"
                        aria-hidden="true"
                    >
                        RTL
                    </div>
                    <div class="flex flex-1 flex-col px-[10px] pt-5 pb-3">
                        <p
                            class="text-[11px] leading-[13px] font-semibold whitespace-pre text-site-red uppercase"
                        >
                            {{ post.category.name
                            }}<template v-if="post.country"
                                >{{ '  ·  ' }}{{ post.country }}</template
                            ><template v-if="post.level"
                                >{{ '  ·  ' }}{{ post.level }}</template
                            >
                        </p>
                        <h2
                            class="mt-3 text-[21px] leading-[27px] font-semibold text-site-ink"
                        >
                            <Link
                                :href="post.url"
                                class="group-focus-within:underline after:absolute after:inset-0 after:rounded-[20px] focus-visible:outline-none"
                                >{{ post.title }}</Link
                            >
                        </h2>
                        <div
                            class="mt-auto flex items-end justify-between gap-4 pt-4"
                        >
                            <p
                                class="line-clamp-3 text-[13px] leading-5 text-site-muted"
                            >
                                {{ post.summary }}
                            </p>
                            <span
                                aria-hidden="true"
                                class="text-[23px] leading-[27.6px] font-medium text-site-red transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                                ><SiteArrow glyph="↗"
                            /></span>
                        </div>
                    </div>
                </article>
            </div>

            <SitePagination
                :pagination="records.pagination"
                @loading="loadingPage = $event"
            />
        </div>
    </div>
</template>
