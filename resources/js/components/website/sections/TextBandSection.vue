<script setup lang="ts">
import { computed, ref } from 'vue';
import { useScrollBand } from '@/lib/scrollBand';

/**
 * Scrolling text band: huge uppercase words, solid and outlined, in rows that
 * slide in opposite directions as the page scrolls (Website CMS → page
 * sections → Scrolling text band).
 */
const props = defineProps<{
    data: {
        rows: {
            words: string;
            style: 'alternate' | 'alternate_outline' | 'solid' | 'outline';
            direction: 'left_to_right' | 'right_to_left';
        }[];
        speed: number;
    };
    dark?: boolean;
}>();

const root = ref<HTMLElement | null>(null);
useScrollBand(root, () => props.data.speed);

// One group repeated: more than the widest screen needs, plus a spare.
const REPEATS = 8;

const rows = computed(() =>
    props.data.rows
        .map((row) => ({
            ...row,
            phrases: row.words
                .split('\n')
                .map((w) => w.trim())
                .filter(Boolean),
        }))
        .filter((row) => row.phrases.length),
);

function outlined(style: string, index: number): boolean {
    if (style === 'outline') {
        return true;
    }

    if (style === 'solid') {
        return false;
    }

    return style === 'alternate' ? index % 2 === 1 : index % 2 === 0;
}
</script>

<template>
    <div
        v-if="rows.length"
        ref="root"
        :style="{ '--band-ink': dark ? '#fff' : 'var(--color-site-ink)' }"
        class="flex flex-col gap-1 overflow-hidden select-none sm:gap-2"
    >
        <p class="sr-only">
            {{ rows.flatMap((r) => r.phrases).join(', ') }}
        </p>
        <div
            v-for="(row, r) in rows"
            :key="r"
            aria-hidden="true"
            data-band-row
            :data-direction="row.direction"
            class="flex w-max will-change-transform"
        >
            <div
                v-for="n in REPEATS"
                :key="n"
                :data-band-unit="n === 1 ? '' : undefined"
                class="flex shrink-0 items-center"
            >
                <template v-for="(phrase, i) in row.phrases" :key="i">
                    <span
                        class="text-[56px] leading-[1.05] font-extrabold tracking-[-0.02em] whitespace-nowrap uppercase sm:text-[88px] lg:text-[120px]"
                        :class="
                            outlined(row.style, i)
                                ? 'text-transparent [-webkit-text-stroke:2px_var(--band-ink)] [paint-order:stroke_fill]'
                                : 'text-(--band-ink)'
                        "
                        >{{ phrase }}</span
                    >
                    <span
                        class="mx-5 size-2.5 shrink-0 rounded-full bg-site-red sm:mx-8 sm:size-3.5"
                    />
                </template>
            </div>
        </div>
    </div>
</template>
