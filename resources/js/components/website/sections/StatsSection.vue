<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import SiteLink from '@/components/website/SiteLink.vue';
import { vScrollAnim } from '@/lib/scrollAnimation';
import ArrowLink from '@/components/website/ArrowLink.vue';
import SectionHeading from '@/components/website/SectionHeading.vue';
import type { SiteImage } from '@/types/website';
import type { LinkValue } from '@/types/website';

/**
 * Figma "Why RTL" (node 12:83): key figures with separators. With a university
 * heading, universities sit on the left and the figures two to a row beside
 * them.
 */
const props = defineProps<{
    data: {
        items: { value: string; label: string }[];
        note: string;
        link: LinkValue;
        uni_eyebrow?: string;
        uni_title?: string;
        uni_description?: string;
        universities?: { name: string; logo: SiteImage | null }[];
    };
    records?: {
        universities: {
            name: string;
            url: string;
            logo: SiteImage | null;
        }[];
    } | null;
    dark?: boolean;
}>();

const split = computed(() => Boolean(props.data.uni_title));
const universities = computed(() => {
    const own = (props.data.universities ?? [])
        // A logo on its own is enough; so is a name.
        .filter((u) => u.logo || u.name)
        .map((u) => ({ ...u, url: '' }));

    return own.length ? own : (props.records?.universities ?? []);
});

/**
 * Count-up: "5,000+" counts from 0 when the figures scroll into view. The
 * prefix, suffix and thousands commas are kept; text without a number
 * stays as written, and reduced-motion visitors see the final value.
 */
const root = ref<HTMLElement | null>(null);
const shown = ref<string[]>(props.data.items.map((item) => item.value));
let observer: IntersectionObserver | undefined;
let frame = 0;

function parts(value: string) {
    const m = value.match(/^(\D*)(\d[\d,]*)(.*)$/);

    return m
        ? {
              pre: m[1],
              num: Number(m[2].replace(/,/g, '')),
              comma: m[2].includes(','),
              post: m[3],
          }
        : null;
}

function format(n: number, comma: boolean): string {
    return comma
        ? Math.round(n).toLocaleString('en-US')
        : String(Math.round(n));
}

function run(): void {
    const start = performance.now();
    const duration = 1800;
    const tick = (now: number) => {
        const t = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - t, 3);

        shown.value = props.data.items.map((item) => {
            const p = parts(item.value);

            return p
                ? p.pre + format(p.num * eased, p.comma) + p.post
                : item.value;
        });

        if (t < 1) {
            frame = requestAnimationFrame(tick);
        }
    };

    frame = requestAnimationFrame(tick);
}

onMounted(() => {
    if (
        !root.value ||
        typeof IntersectionObserver === 'undefined' ||
        window.matchMedia('(prefers-reduced-motion: reduce)').matches ||
        !props.data.items.some((item) => parts(item.value))
    ) {
        return;
    }

    shown.value = props.data.items.map((item) => {
        const p = parts(item.value);

        return p ? p.pre + format(0, p.comma) + p.post : item.value;
    });
    observer = new IntersectionObserver(
        (entries) => {
            if (entries.some((e) => e.isIntersecting)) {
                observer?.disconnect();
                run();
            }
        },
        { threshold: 0.4 },
    );
    observer.observe(root.value);
});

onBeforeUnmount(() => {
    observer?.disconnect();
    cancelAnimationFrame(frame);
});
</script>

<template>
    <div
        class="site-container"
        :class="
            split &&
            'grid items-center gap-10 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:gap-16'
        "
    >
        <div v-if="split" class="min-w-0">
            <SectionHeading
                :eyebrow="data.uni_eyebrow"
                :title="data.uni_title"
                :description="data.uni_description"
                :dark="dark"
            />
            <ul
                v-if="universities.length"
                class="mt-7 grid grid-cols-2 gap-3 max-sm:gap-2"
            >
                <li v-for="(u, i) in universities" :key="i">
                    <component
                        :is="u.url ? SiteLink : 'div'"
                        :href="u.url || undefined"
                        class="flex h-full items-center rounded-[14px] border border-site-line bg-white p-3 transition-colors"
                        :class="[
                            u.url && 'hover:border-site-red',
                            u.logo
                                ? 'min-h-24 flex-col justify-center gap-2 text-center'
                                : 'gap-3 max-sm:flex-col max-sm:gap-2 max-sm:text-center',
                        ]"
                    >
                        <img
                            v-if="u.logo"
                            :src="u.logo.url"
                            :alt="u.name || u.logo.alt || 'University logo'"
                            class="h-14 w-full object-contain max-sm:h-10"
                            loading="lazy"
                        />
                        <span
                            v-else
                            class="grid size-12 shrink-0 place-items-center rounded-full bg-site-sand text-[18px] font-bold text-site-red"
                            aria-hidden="true"
                            >{{ u.name.charAt(0) }}</span
                        >
                        <span
                            v-if="u.name"
                            class="min-w-0 text-[14px] leading-5 font-semibold break-words text-site-ink"
                            >{{ u.name }}</span
                        >
                    </component>
                </li>
            </ul>
            <ArrowLink
                v-if="data.link.url"
                :href="data.link.url"
                :tone="dark ? 'white' : 'ink'"
                class="mt-7 text-[14px]"
                >{{ data.link.label }}</ArrowLink
            >
        </div>

        <div ref="root" class="min-w-0">
            <dl
                class="grid grid-cols-2"
                :class="
                    split
                        ? 'gap-4'
                        : 'gap-y-10 max-sm:gap-y-7 lg:grid-cols-4 lg:pt-[5px]'
                "
            >
                <div
                    v-for="(item, i) in data.items"
                    :key="i"
                    v-scroll-anim="{ role: 'body', index: i }"
                    data-fx="stat"
                    :class="
                        split
                            ? 'rounded-[18px] bg-white px-4 py-8 text-center lg:py-12'
                            : [
                                  'lg:border-l lg:border-[#ded5d1] lg:pl-6 lg:first:border-0 lg:first:pl-0',
                                  i % 2 === 1 &&
                                      'border-l border-[#ded5d1] pl-5 lg:pl-6',
                              ]
                    "
                >
                    <dt class="sr-only">{{ item.label }}</dt>
                    <dd>
                        <span
                            class="block text-[36px] leading-none font-bold tracking-[-2px] text-site-red sm:text-[54px] sm:leading-[54.05px]"
                            >{{ shown[i] ?? item.value }}</span
                        >
                        <span
                            class="mt-2 block text-[14px] leading-[19px] font-medium sm:mt-4 sm:text-[15px] sm:leading-[21px] lg:mt-[21px]"
                            :class="
                                dark && !split ? 'text-white' : 'text-site-ink'
                            "
                            >{{ item.label }}</span
                        >
                    </dd>
                </div>
            </dl>
            <p
                v-if="split && data.note"
                class="mt-4 text-[11px] leading-[14.3px] text-site-muted"
            >
                {{ data.note }}
            </p>
        </div>

        <div
            v-if="!split && (data.note || data.link.url)"
            class="mt-8 flex flex-col gap-3 sm:mt-10 sm:flex-row sm:items-center sm:justify-between lg:mt-[52px]"
        >
            <p class="text-[11px] leading-[14.3px] text-site-muted">
                {{ data.note }}
            </p>
            <ArrowLink
                v-if="data.link.url"
                :href="data.link.url"
                tone="ink"
                class="text-[13px] sm:w-[258px]"
                >{{ data.link.label }}</ArrowLink
            >
        </div>
    </div>
</template>
