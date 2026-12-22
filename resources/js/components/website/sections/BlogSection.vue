<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import ArrowLink from '@/components/website/ArrowLink.vue';
import JournalCard from '@/components/website/JournalCard.vue';
import PostCard from '@/components/website/PostCard.vue';
import SectionHeading from '@/components/website/SectionHeading.vue';
import SiteArrow from '@/components/website/SiteArrow.vue';
import SiteButton from '@/components/website/SiteButton.vue';
import SiteImg from '@/components/website/SiteImg.vue';
import BlogGridSkeleton from '@/components/website/skeletons/BlogGridSkeleton.vue';
import { truncateChars } from '@/lib/format';
import type { LinkValue, Pagination, PostCard as Post } from '@/types/website';

/**
 * Homepage: Figma "Latest insights" (node 12:166).
 * Blog page ("Full blog listing"): Figma "RTL Bangladesh — Blog", with the
 * featured article, search, category pills, article cards and pages.
 */
const props = defineProps<{
    data: {
        eyebrow: string;
        title: string;
        description: string;
        link: LinkValue;
        all: boolean;
        excerpt_limit?: number;
        featured_excerpt_limit?: number;
        featured_label: string;
        featured_note: string;
        featured_button: string;
    };
    records: {
        items: Post[];
        featured?: Post | null;
        pagination?: Pagination;
        categories?: { name: string; slug: string }[];
        tag_name?: string | null;
        filters?: { category: string; tag?: string; q: string };
    } | null;
    dark?: boolean;
}>();

const page = usePage();
const basePath = computed(() => page.url.split('?')[0] || '/blogs');
const search = ref(props.records?.filters?.q ?? '');
const loadingPage = ref(false);

function goToPage(event: MouseEvent, url: string): void {
    if (
        event.metaKey ||
        event.ctrlKey ||
        event.shiftKey ||
        event.altKey ||
        event.button !== 0
    ) {
        return;
    }

    event.preventDefault();
    if (loadingPage.value) {
        return;
    }

    router.get(
        url,
        {},
        {
            preserveScroll: true,
            preserveState: true,
            onStart: () => {
                loadingPage.value = true;
            },
            onFinish: () => {
                loadingPage.value = false;
            },
        },
    );
}

watch(
    () => props.records?.filters?.q,
    (value) => {
        search.value = value ?? '';
    },
);

function filter(category: string | null, clearTag = false): void {
    const query: Record<string, string> = {};
    const cat = category ?? props.records?.filters?.category ?? '';
    const tag = clearTag ? '' : (props.records?.filters?.tag ?? '');

    if (cat) {
        query.category = cat;
    }

    if (tag) {
        query.tag = tag;
    }

    if (search.value.trim()) {
        query.q = search.value.trim();
    }

    router.get(basePath.value, query, {
        preserveScroll: true,
        preserveState: true,
        onStart: () => {
            loadingPage.value = true;
        },
        onFinish: () => {
            loadingPage.value = false;
        },
    });
}

const pill = (active: boolean) =>
    [
        'inline-flex h-10 cursor-pointer items-center rounded-full border px-4 text-[13px] font-medium transition-colors',
        active
            ? 'border-site-red bg-site-red text-white'
            : 'border-site-line bg-white text-site-ink hover:border-site-ink',
    ].join(' ');
</script>

<template>
    <!-- Blog page -->
    <div v-if="data.all" class="site-container">
        <article
            v-if="records?.featured"
            class="group relative grid overflow-hidden rounded-[12px] bg-site-ink lg:min-h-[406px] lg:grid-cols-[minmax(0,616px)_1fr]"
        >
            <SiteImg
                v-if="records.featured.image"
                :image="records.featured.image"
                eager
                :alt="''"
                class="block aspect-[16/10] size-full lg:aspect-auto lg:h-full"
            />
            <div
                class="flex flex-col justify-center px-6 py-8 sm:px-10 lg:px-11 lg:py-10"
            >
                <p
                    class="text-[11px] leading-[14px] font-semibold text-site-coral uppercase"
                >
                    {{
                        [data.featured_label, records.featured.label]
                            .filter(Boolean)
                            .join(' / ')
                    }}
                </p>
                <h2
                    class="mt-5 max-w-[380px] text-[28px] leading-[1.2] font-bold text-white sm:text-[36px] sm:leading-[43px] lg:mt-6"
                >
                    {{ records.featured.title }}
                </h2>
                <p
                    v-if="records.featured.excerpt"
                    class="mt-4 max-w-[440px] text-[16px] leading-[24px] text-site-on-dark lg:mt-5"
                >
                    {{
                        truncateChars(
                            records.featured.excerpt,
                            data.featured_excerpt_limit || 145,
                        )
                    }}
                </p>
                <p
                    v-if="data.featured_note"
                    class="mt-5 text-[12px] leading-4 text-white lg:mt-6"
                >
                    {{ data.featured_note }}
                </p>
                <div class="mt-6 lg:mt-7">
                    <SiteButton
                        :href="records.featured.url"
                        class="min-w-[212px] justify-start!"
                        >{{
                            data.featured_button || 'Read the story'
                        }}</SiteButton
                    >
                </div>
            </div>
        </article>

        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            :class="records?.featured ? 'mt-12 lg:mt-[48px]' : ''"
        >
            <h2 class="site-title text-site-ink">
                {{ data.title }}
            </h2>
            <form
                role="search"
                class="w-full sm:w-[304px]"
                @submit.prevent="filter(null)"
            >
                <label for="blog-search" class="sr-only">Search articles</label>
                <input
                    id="blog-search"
                    v-model="search"
                    type="search"
                    placeholder="Search articles…"
                    class="h-11 w-full rounded-[4px] border border-site-line bg-white px-[15px] text-[14px] text-site-ink outline-none placeholder:text-site-muted focus:border-site-red focus:ring-3 focus:ring-site-red/15"
                    @search="filter(null)"
                />
            </form>
        </div>

        <ul
            v-if="records?.categories?.length || records?.filters?.tag"
            class="-mx-4 mt-6 no-scrollbar flex gap-2.5 overflow-x-auto px-4 pb-2 sm:mx-0 sm:flex-wrap sm:px-0 sm:pb-0 lg:mt-5.5"
            aria-label="Categories"
        >
            <li class="shrink-0">
                <Link
                    :href="basePath"
                    preserve-scroll
                    preserve-state
                    :class="
                        pill(
                            !records.filters?.category &&
                                !records.filters?.tag &&
                                !records.filters?.q,
                        )
                    "
                    :aria-current="
                        !records.filters?.category &&
                        !records.filters?.tag &&
                        !records.filters?.q
                            ? 'true'
                            : undefined
                    "
                    @click="search = ''"
                    >All articles</Link
                >
            </li>
            <li v-for="c in records.categories" :key="c.slug" class="shrink-0">
                <button
                    type="button"
                    :class="pill(records.filters?.category === c.slug)"
                    :aria-pressed="records.filters?.category === c.slug"
                    @click="filter(c.slug, true)"
                >
                    {{ c.name }}
                </button>
            </li>
            <li v-if="records.filters?.tag" class="shrink-0">
                <button
                    type="button"
                    :class="pill(true)"
                    @click="filter(null, true)"
                >
                    #{{ records.tag_name ?? records.filters.tag }} ×
                </button>
            </li>
        </ul>

        <BlogGridSkeleton
            v-if="loadingPage"
            :count="records?.items.length || 6"
        />
        <p
            v-else-if="!records?.items.length"
            class="mt-10 rounded-[8px] border border-site-line p-8 text-site-muted"
        >
            {{
                records?.filters?.q ||
                records?.filters?.category ||
                records?.filters?.tag
                    ? 'No articles match your search.'
                    : 'New articles are on their way.'
            }}
        </p>
        <ul
            v-else
            class="mt-8 grid gap-6 md:grid-cols-2 lg:mt-[36px] lg:grid-cols-3 lg:gap-y-[30px]"
        >
            <li v-for="post in records.items" :key="post.id">
                <JournalCard
                    :post="post"
                    :excerpt-limit="data.excerpt_limit || 105"
                />
            </li>
        </ul>

        <nav
            v-if="records?.pagination"
            class="mt-10 flex flex-col items-center justify-between gap-4 border-t border-site-line pt-6 sm:flex-row lg:mt-[49px]"
            aria-label="Pages"
        >
            <p class="flex items-center gap-2 text-[13px] text-site-muted">
                <span>
                    Showing {{ records.items.length }}
                    {{ records.items.length === 1 ? 'article' : 'articles'
                    }}<template v-if="records.pagination.last > 1">
                        of {{ records.pagination.total }}</template
                    >
                </span>
                <span
                    v-if="loadingPage"
                    class="inline-flex items-center gap-1.5 text-site-red"
                    aria-live="polite"
                >
                    <span
                        class="size-3.5 animate-spin rounded-full border-2 border-site-red/30 border-t-site-red"
                        aria-hidden="true"
                    />
                    Loading…
                </span>
            </p>
            <div
                class="flex flex-wrap items-center justify-center gap-1.5 sm:gap-2"
                :class="loadingPage ? 'pointer-events-none opacity-60' : ''"
            >
                <a
                    v-if="records.pagination.prev"
                    :href="records.pagination.prev"
                    class="mr-1 inline-flex items-center gap-1.5 text-[13px] font-semibold text-site-red hover:underline sm:mr-3 sm:gap-2"
                    @click="goToPage($event, records.pagination.prev)"
                >
                    <SiteArrow glyph="←" /> Previous
                </a>
                <template v-for="p in records.pagination.pages" :key="p.number">
                    <span
                        v-if="p.number === records.pagination.current"
                        class="grid size-9 place-items-center rounded-[4px] bg-site-ink text-[13px] font-semibold text-white sm:size-11 sm:text-[14px]"
                        aria-current="page"
                        >{{ p.number }}</span
                    >
                    <a
                        v-else
                        :href="p.url"
                        class="grid size-9 place-items-center rounded-[4px] border border-site-line text-[13px] font-semibold text-site-ink hover:border-site-ink sm:size-11 sm:text-[14px]"
                        @click="goToPage($event, p.url)"
                        >{{ p.number }}</a
                    >
                </template>
                <a
                    v-if="records.pagination.next"
                    :href="records.pagination.next"
                    class="ml-1 inline-flex items-center gap-1.5 text-[13px] font-semibold text-site-red hover:underline sm:ml-[22px] sm:gap-2"
                    @click="goToPage($event, records.pagination.next)"
                >
                    Next <SiteArrow glyph="→" />
                </a>
                <span
                    v-else
                    class="ml-1 inline-flex items-center gap-1.5 text-[13px] font-semibold text-site-red/45 sm:ml-[22px] sm:gap-2"
                    aria-disabled="true"
                    >Next <SiteArrow glyph="→"
                /></span>
            </div>
        </nav>
    </div>

    <!-- Homepage -->
    <div v-else class="site-container">
        <div
            class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between"
        >
            <SectionHeading
                :eyebrow="data.eyebrow"
                :title="data.title"
                :description="data.description"
                :dark="dark"
            />
            <ArrowLink
                v-if="data.link.url"
                :href="data.link.url"
                :tone="dark ? 'white' : 'red'"
                class="shrink-0 text-[13px] lg:mb-[5px] lg:w-[175px]"
                >{{ data.link.label }}</ArrowLink
            >
        </div>
        <p
            v-if="!records?.items.length"
            class="mt-10 rounded-[20px] bg-site-sand p-8 text-site-muted"
        >
            New articles are on their way.
        </p>
        <ul
            v-else
            class="-mx-4 mt-9 no-scrollbar flex snap-x snap-mandatory scroll-px-4 gap-5 overflow-x-auto px-4 pt-1 pb-4 max-sm:mt-6 max-sm:gap-3 sm:-mx-6 sm:scroll-px-6 sm:px-6 md:mx-0 md:grid md:grid-cols-2 md:overflow-visible md:px-0 md:pt-0 md:pb-0 lg:mt-8.25 lg:grid-cols-3 lg:gap-6"
        >
            <li
                v-for="post in records.items"
                :key="post.id"
                class="w-[78vw] max-w-[340px] shrink-0 snap-start sm:w-[60vw] md:w-auto md:max-w-none"
            >
                <PostCard
                    :post="post"
                    :excerpt-limit="data.excerpt_limit || 95"
                />
            </li>
        </ul>
    </div>
</template>
