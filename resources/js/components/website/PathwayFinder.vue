<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ArrowLink from '@/components/website/ArrowLink.vue';
import CollapsibleFilter from '@/components/website/CollapsibleFilter.vue';
import FinderSelect from '@/components/website/FinderSelect.vue';
import SiteArrow from '@/components/website/SiteArrow.vue';
import type { LinkValue, Option } from '@/types/website';

/**
 * "Find your pathway" (roadmap Q8), shared by both homepage banners.
 * card: Figma homepage "Hero and service finder" (node 12:32).
 * bar:  the full-width banner design ("Hero and service finder.png").
 * A tab without a link searches the Pathways page in its category; a tab
 * with a link opens that page.
 */
const props = withDefaults(
    defineProps<{
        tabs: { label: string; url: string }[];
        help: LinkValue;
        records: { countries: Option[]; levels: Option[]; action: string };
        variant?: 'card' | 'bar';
    }>(),
    { variant: 'card' },
);

const list = computed(() =>
    props.tabs.length ? props.tabs : [{ label: 'Find a course', url: '' }],
);
const tab = ref(0);
const country = ref('');
const level = ref('');
const activeTab = computed(() => list.value[tab.value] ?? list.value[0]);
const category = computed(() =>
    activeTab.value.label
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-|-$/g, ''),
);
// Skilled migration is not about studying, so it only asks where to go.
const needsLevel = computed(
    () => !activeTab.value.url && category.value !== 'skilled-migration',
);
const filterCount = computed(
    () => (country.value ? 1 : 0) + (needsLevel.value && level.value ? 1 : 0),
);
const tabList = ref<HTMLElement | null>(null);

/** Phones and tablets: bring the chosen tab into view inside the scrolling row (never moves the page). */
function chooseTab(i: number, event: Event): void {
    tab.value = i;

    const row = tabList.value;
    const el = event.currentTarget as HTMLElement | null;

    if (row && el) {
        row.scrollTo({
            left: el.offsetLeft - (row.clientWidth - el.offsetWidth) / 2,
            behavior: 'smooth',
        });
    }
}
const bar = computed(() => props.variant === 'bar');
// Figma bar design: the tabs are 219, 198 and 174px wide, then fit their text.
const BAR_WIDTHS = ['lg:min-w-[219px]', 'lg:min-w-[198px]', 'lg:min-w-[174px]'];

const ready = computed(
    () => !!country.value && (!needsLevel.value || !!level.value),
);

function find(): void {
    if (!ready.value) {
        return;
    }

    const target =
        activeTab.value.url || props.records.action || '/our-partners';

    if (/^https?:\/\//i.test(target)) {
        window.location.href = target;

        return;
    }

    // Build clean SEO-friendly path for the Pathways finder: /pathways/{category}/{country}/{level?}
    if (!activeTab.value.url && target === '/pathways' && category.value) {
        const segments = [
            '/pathways',
            encodeURIComponent(category.value),
            encodeURIComponent(country.value),
        ];

        if (needsLevel.value && level.value) {
            segments.push(encodeURIComponent(level.value));
        }

        router.get(segments.join('/'));

        return;
    }

    const query: Record<string, string> = {};

    if (country.value) {
        query.country = country.value;
    }

    if (needsLevel.value && level.value) {
        query.level = level.value;
    }

    router.get(target, query);
}

const fieldLabel =
    'block text-[11px] leading-[13px] font-semibold text-site-muted uppercase';
const selectBox = computed(() =>
    [
        'mt-[10px] flex h-[30px] items-center max-lg:mt-1.5 max-lg:h-7 max-lg:text-[14px]',
        bar.value
            ? 'text-[17px] leading-[22px]'
            : 'text-[16px] leading-[20.8px]',
    ].join(' '),
);
</script>

<template>
    <form
        data-fx="glass"
        class="relative bg-white"
        :class="
            bar
                ? 'overflow-hidden rounded-[6px] pb-6 shadow-[0_12px_30px_rgba(0,0,0,0.18)] max-lg:rounded-xl max-lg:pb-0 lg:h-[148px] lg:pb-0'
                : 'rounded-[20px] border border-site-warm-line px-3 pt-[9px] pb-6 shadow-[0_12px_30px_rgba(0,0,0,0.12)] max-lg:rounded-xl max-lg:p-0 lg:h-[160px]'
        "
        aria-label="Find your pathway"
        @submit.prevent="find"
    >
        <CollapsibleFilter
            expanded
            :count="filterCount"
            :summary="activeTab.label"
        >
            <div
                class="flex items-center gap-2"
                :class="
                    bar
                        ? 'h-[50px] max-lg:h-auto max-lg:px-4 max-lg:pt-1 max-lg:pb-4'
                        : 'border-b border-site-tab-line pb-[10px] max-lg:border-0 max-lg:px-4 max-lg:pt-1 max-lg:pb-4'
                "
            >
                <div
                    ref="tabList"
                    class="flex flex-1 overflow-x-auto max-lg:no-scrollbar max-lg:snap-x max-lg:gap-2 max-lg:scroll-smooth"
                    :class="
                        bar
                            ? 'h-full max-lg:h-auto'
                            : '-mx-1 gap-1 px-1 max-lg:mx-0 max-lg:px-0'
                    "
                    role="tablist"
                    aria-label="Visa type"
                >
                    <button
                        v-for="(t, i) in list"
                        :key="t.label"
                        type="button"
                        role="tab"
                        :aria-selected="i === tab"
                        class="shrink-0 text-left text-[14px] leading-[19.5px] whitespace-nowrap transition-colors max-lg:h-12 max-lg:snap-center max-lg:rounded-full max-lg:px-7 max-lg:text-center max-lg:text-[15px] max-lg:leading-none"
                        :class="[
                            bar
                                ? ['h-full px-[26px]', BAR_WIDTHS[i]]
                                : [
                                      'h-10 rounded-[10px] px-[22px] lg:min-w-[180px]',
                                      i === tab && 'lg:min-w-[204px]',
                                  ],
                            i === tab
                                ? 'bg-site-red font-semibold text-white'
                                : 'font-medium text-site-ink hover:bg-site-sand max-lg:bg-site-sand/70',
                        ]"
                        @click="chooseTab(i, $event)"
                    >
                        {{ t.label }}
                    </button>
                </div>
                <div
                    v-if="help.url"
                    class="hidden shrink-0 lg:block"
                    :class="bar ? 'w-[150px] pr-6 lg:mr-[34px]' : 'pr-[10px]'"
                >
                    <ArrowLink
                        :href="help.url"
                        arrow="→"
                        weight="normal"
                        class="text-[13px] font-medium"
                        >{{ help.label }}</ArrowLink
                    >
                </div>
            </div>
            <div
                v-if="bar"
                class="mx-6 h-px bg-site-tab-line max-lg:hidden"
                aria-hidden="true"
            />

            <div
                class="grid gap-5 lg:gap-0"
                :class="
                    bar
                        ? 'px-6 pt-5 max-lg:grid-cols-2 max-lg:gap-2.5 max-lg:px-4 max-lg:pt-0 max-lg:pb-5 lg:grid-cols-[401px_1fr_237px] lg:items-start lg:pt-[22px]'
                        : 'px-3 pt-5 max-lg:grid-cols-2 max-lg:gap-2.5 max-lg:px-4 max-lg:pt-0 max-lg:pb-5 lg:grid-cols-[400px_1fr_237px] lg:items-center lg:pt-[10px]'
                "
            >
                <div
                    class="relative max-lg:min-w-0 max-lg:rounded-lg max-lg:bg-site-sand/60 max-lg:px-3 max-lg:py-3 lg:border-r lg:border-site-tab-line"
                    :class="[
                        bar ? 'lg:pt-px lg:pb-[3px]' : 'lg:pt-[10px] lg:pr-6',
                        !needsLevel && 'max-lg:col-span-2',
                    ]"
                >
                    <label for="finder-country" :class="fieldLabel"
                        ><span class="max-lg:hidden"
                            >Where do you want to go?</span
                        ><span class="lg:hidden">Where to go?</span>
                        <span class="text-site-red">*</span></label
                    >
                    <div :class="selectBox">
                        <FinderSelect
                            id="finder-country"
                            v-model="country"
                            placeholder="Choose your destination"
                            short-placeholder="Destination"
                            :options="records.countries"
                        />
                    </div>
                </div>
                <div
                    v-if="needsLevel"
                    class="relative max-lg:min-w-0 max-lg:rounded-lg max-lg:bg-site-sand/60 max-lg:px-3 max-lg:py-3"
                    :class="
                        bar
                            ? 'lg:pt-px lg:pl-[29px]'
                            : 'lg:pt-[10px] lg:pl-[29px]'
                    "
                >
                    <label for="finder-level" :class="fieldLabel"
                        ><span class="max-lg:hidden"
                            >What would you like to study?</span
                        ><span class="lg:hidden">What to study?</span>
                        <span class="text-site-red">*</span></label
                    >
                    <div :class="selectBox">
                        <FinderSelect
                            id="finder-level"
                            v-model="level"
                            placeholder="Choose your study level"
                            short-placeholder="Study level"
                            :options="records.levels"
                        />
                    </div>
                </div>
                <div v-else class="hidden lg:block" />
                <button
                    type="submit"
                    data-fx="btn"
                    :disabled="!ready"
                    class="flex h-[50px] items-center justify-center gap-2.5 bg-site-red px-5 text-[15px] font-semibold text-white transition-colors hover:bg-site-red-dark focus-visible:ring-4 focus-visible:ring-site-red/30 focus-visible:outline-none disabled:cursor-not-allowed disabled:bg-gray-300 disabled:text-gray-500 disabled:hover:bg-gray-300 max-lg:col-span-2 max-lg:h-12 max-lg:rounded-lg max-lg:text-[14px] lg:justify-start"
                    :class="
                        bar
                            ? 'rounded-site-btn'
                            : 'rounded-site-btn lg:mt-[15px]'
                    "
                >
                    Find my pathway <SiteArrow glyph="→" />
                </button>
            </div>
        </CollapsibleFilter>
    </form>
</template>
