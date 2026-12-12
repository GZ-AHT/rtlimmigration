<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { vScrollAnim } from '@/lib/scrollAnimation';
import ArrowLink from '@/components/website/ArrowLink.vue';
import type { LinkValue } from '@/types/website';

/** Figma "Why RTL" (node 12:83): key figures with separators. */
const props = defineProps<{
    data: {
        items: { value: string; label: string }[];
        note: string;
        link: LinkValue;
    };
    dark?: boolean;
}>();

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
    <div ref="root" class="site-container">
        <dl
            class="grid grid-cols-2 gap-y-10 max-sm:gap-y-7 lg:grid-cols-4 lg:pt-[5px]"
        >
            <div
                v-for="(item, i) in data.items"
                :key="i"
                v-scroll-anim="{ role: 'body', index: i }"
                data-fx="stat"
                class="lg:border-l lg:border-[#ded5d1] lg:pl-6 lg:first:border-0 lg:first:pl-0"
                :class="i % 2 === 1 && 'border-l border-[#ded5d1] pl-5 lg:pl-6'"
            >
                <dt class="sr-only">{{ item.label }}</dt>
                <dd>
                    <span
                        class="block text-[36px] leading-none font-bold tracking-[-2px] text-site-red sm:text-[54px] sm:leading-[54.05px]"
                        >{{ shown[i] ?? item.value }}</span
                    >
                    <span
                        class="mt-2 block text-[14px] leading-[19px] font-medium sm:mt-4 sm:text-[15px] sm:leading-[21px] lg:mt-[21px]"
                        :class="dark ? 'text-white' : 'text-site-ink'"
                        >{{ item.label }}</span
                    >
                </dd>
            </div>
        </dl>
        <div
            v-if="data.note || data.link.url"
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
