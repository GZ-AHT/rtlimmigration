<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import BannerMedia from '@/components/website/BannerMedia.vue';
import { overlayStyle } from '@/components/website/banner';
import SiteArrow from '@/components/website/SiteArrow.vue';
import SiteImg from '@/components/website/SiteImg.vue';
import SitePagination from '@/components/website/SitePagination.vue';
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
        filters: { category: string; country: string; level: string };
        countries: { value: string; label: string }[];
        levels: { value: string; label: string }[];
    } | null;
}>();

const overlay = computed(() =>
    overlayStyle({
        overlay: 'solid',
        overlay_opacity: props.data.overlay_opacity,
    }),
);
const title = computed(
    () => props.records?.category?.name || props.data.title || 'Pathways',
);

/** Tab links keep the destination and level that were searched. */
function tabHref(slug: string): string {
    const query = new URLSearchParams();
    const f = props.records?.filters;

    if (slug) {
        query.set('category', slug);
    }

    if (f?.country) {
        query.set('country', f.country);
    }

    if (f?.level) {
        query.set('level', f.level);
    }

    const qs = query.toString();

    return window.location.pathname + (qs ? `?${qs}` : '');
}

const chosen = computed(() => {
    const f = props.records?.filters;
    const country = props.records?.countries.find(
        (c) => c.value === f?.country,
    )?.label;
    const level = props.records?.levels.find(
        (l) => l.value === f?.level,
    )?.label;

    return [country, level].filter(Boolean).join(' · ');
});

const tab = (active: boolean) =>
    [
        'inline-flex h-11 items-center rounded-full border px-5 text-[14px] font-medium whitespace-nowrap transition-colors',
        active
            ? 'border-site-red bg-site-red text-white'
            : 'border-site-line bg-white text-site-ink hover:border-site-red hover:text-site-red',
    ].join(' ');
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
                class="relative site-container py-16 max-sm:py-12 lg:py-[88px]"
            >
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
                <p
                    v-if="chosen"
                    class="mt-4 inline-flex rounded-full bg-white/15 px-4 py-1.5 text-[13px] font-medium text-white backdrop-blur-sm"
                >
                    {{ chosen }}
                </p>
            </div>
        </BannerMedia>

        <div v-if="records" class="site-container py-10 max-sm:py-8 lg:py-14">
            <nav
                class="-mx-1 no-scrollbar flex gap-2 overflow-x-auto px-1 pb-1"
                aria-label="Pathway categories"
            >
                <Link
                    :href="tabHref('')"
                    preserve-scroll
                    :class="tab(!records.category)"
                    >All</Link
                >
                <Link
                    v-for="c in records.categories"
                    :key="c.slug"
                    :href="tabHref(c.slug)"
                    preserve-scroll
                    :class="tab(records.category?.slug === c.slug)"
                    >{{ c.name }}</Link
                >
            </nav>

            <p
                v-if="records.items.length === 0"
                class="mt-10 rounded-[16px] bg-site-sand px-6 py-10 text-center text-[15px] text-site-muted"
            >
                {{
                    data.empty_text ||
                    'No pathway articles match yet. Try another category or destination.'
                }}
            </p>

            <div
                v-else
                class="mt-8 grid gap-6 max-sm:mt-6 max-sm:gap-4 sm:grid-cols-2 lg:grid-cols-3"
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

            <SitePagination :pagination="records.pagination" />
        </div>
    </div>
</template>
