<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import SiteArrow from '@/components/website/SiteArrow.vue';
import type { Pagination } from '@/types/website';

const props = defineProps<{
    pagination: Pagination;
    dark?: boolean;
}>();

const navRef = ref<HTMLElement | null>(null);

const navBtnClass = computed(() => [
    'inline-flex h-10 items-center gap-1.5 rounded-[10px] border px-3.5 text-[13px] font-semibold transition-all duration-150 focus-visible:ring-4 focus-visible:ring-site-red/25 focus-visible:outline-none',
    props.dark
        ? 'border-white/15 bg-site-panel text-white hover:border-site-coral hover:bg-site-coral hover:text-white'
        : 'border-site-line bg-white text-site-ink shadow-xs hover:border-site-red hover:bg-site-red hover:text-white',
]);

const disabledNavBtnClass = computed(() => [
    'inline-flex h-10 cursor-not-allowed items-center gap-1.5 rounded-[10px] border px-3.5 text-[13px] font-semibold opacity-45',
    props.dark
        ? 'border-white/10 bg-white/5 text-white/60'
        : 'border-site-line bg-site-surface text-site-muted',
]);

const pageLinkClass = computed(() => [
    'grid size-10 place-items-center rounded-[10px] border text-[14px] font-semibold transition-all duration-150 focus-visible:ring-4 focus-visible:ring-site-red/25 focus-visible:outline-none',
    props.dark
        ? 'border-white/15 bg-site-panel text-white hover:border-site-coral hover:text-site-coral'
        : 'border-site-line bg-white text-site-ink shadow-xs hover:border-site-red hover:text-site-red',
]);

function sectionTopY(): number {
    const target =
        navRef.value?.closest('section') ?? navRef.value?.parentElement;

    if (!target) {
        return 0;
    }

    const top = target.getBoundingClientRect().top + window.scrollY;

    return Math.max(0, Math.round(top - 96));
}

function go(event: MouseEvent, url: string): void {
    // Allow new-tab / modified clicks to behave as normal links.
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

    router.get(
        url,
        {},
        {
            preserveScroll: true,
            onStart: () => {
                window.scrollTo({ top: sectionTopY(), behavior: 'smooth' });
            },
            onSuccess: () => {
                void nextTick(() => {
                    window.scrollTo({ top: sectionTopY(), behavior: 'smooth' });
                });
            },
        },
    );
}
</script>

<template>
    <nav
        v-if="pagination.last > 1"
        ref="navRef"
        class="mt-12 flex flex-col items-center justify-between gap-4 border-t pt-6 text-[14px] sm:flex-row"
        :class="dark ? 'border-white/15' : 'border-site-line'"
        aria-label="Pagination"
    >
        <p
            class="text-[13px] font-medium"
            :class="dark ? 'text-site-soft-gray' : 'text-site-muted'"
        >
            Page
            <span
                class="font-semibold"
                :class="dark ? 'text-white' : 'text-site-ink'"
                >{{ pagination.current }}</span
            >
            of
            <span
                class="font-semibold"
                :class="dark ? 'text-white' : 'text-site-ink'"
                >{{ pagination.last }}</span
            >
        </p>

        <div class="flex flex-wrap items-center justify-center gap-2">
            <Link
                v-if="pagination.prev"
                :href="pagination.prev"
                :class="navBtnClass"
                @click="(e: MouseEvent) => go(e, pagination.prev!)"
            >
                <SiteArrow glyph="←" />
                <span>Previous</span>
            </Link>
            <span v-else aria-disabled="true" :class="disabledNavBtnClass">
                <SiteArrow glyph="←" />
                <span>Previous</span>
            </span>

            <div class="flex items-center gap-1.5">
                <template v-for="p in pagination.pages" :key="p.number">
                    <span
                        v-if="p.number === pagination.current"
                        class="grid size-10 place-items-center rounded-[10px] bg-site-red text-[14px] font-semibold text-white shadow-[0_6px_16px_-6px_rgba(219,30,37,0.6)]"
                        aria-current="page"
                    >
                        {{ p.number }}
                    </span>
                    <Link
                        v-else
                        :href="p.url"
                        :class="pageLinkClass"
                        @click="(e: MouseEvent) => go(e, p.url)"
                    >
                        {{ p.number }}
                    </Link>
                </template>
            </div>

            <Link
                v-if="pagination.next"
                :href="pagination.next"
                :class="navBtnClass"
                @click="(e: MouseEvent) => go(e, pagination.next!)"
            >
                <span>Next</span>
                <SiteArrow glyph="→" />
            </Link>
            <span v-else aria-disabled="true" :class="disabledNavBtnClass">
                <span>Next</span>
                <SiteArrow glyph="→" />
            </span>
        </div>
    </nav>
</template>
