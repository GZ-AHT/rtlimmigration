<script setup lang="ts">
import { computed, ref } from 'vue';
import { useScrollBand } from '@/lib/scrollBand';
import type { SiteImage } from '@/types/website';

/**
 * Scrolling text band: very large words, solid and outlined, in rows that
 * slide sideways, with the scroll or by themselves. Lettering, colours,
 * background, overlay and glass effect are set in the page editor (Website
 * CMS → page sections → Scrolling text band).
 */
defineOptions({ inheritAttrs: false });

type Direction = 'left_to_right' | 'right_to_left';

const props = defineProps<{
    data: {
        rows: {
            words: string;
            style: 'alternate' | 'alternate_outline' | 'solid' | 'outline';
            direction: Direction;
        }[];
        single_text: string;
        motion: 'scroll' | 'auto' | 'none';
        speed: number;
        direction: 'rows' | Direction;
        text_transform: 'uppercase' | 'lowercase' | 'capitalize' | 'none';
        font_size: number;
        font_size_mobile: number;
        text_color: string;
        dot_color: string;
        background_color: string;
        background_image: SiteImage | null;
        overlay_color: string;
        overlay_opacity: number;
        glass: boolean;
        glass_blur: number;
        glass_opacity: number;
    };
    dark?: boolean;
}>();

const root = ref<HTMLElement | null>(null);
useScrollBand(
    root,
    () => props.data.speed,
    () => props.data.motion,
);

// One group repeated: more than the widest screen needs, plus a spare.
const REPEATS = 8;
// Short groups are filled up, so small or single texts still cover the screen.
const MIN_PHRASES = 4;

const rows = computed(() => {
    const source = props.data.single_text
        ? [
              {
                  words: props.data.single_text,
                  style: props.data.rows[0]?.style ?? ('solid' as const),
                  direction:
                      props.data.rows[0]?.direction ??
                      ('right_to_left' as const),
              },
          ]
        : props.data.rows;

    return source
        .map((row) => {
            const words = row.words
                .split('\n')
                .map((w) => w.trim())
                .filter(Boolean);
            const times = Math.ceil(MIN_PHRASES / (words.length || 1));

            return {
                style: row.style,
                direction:
                    props.data.direction === 'rows'
                        ? row.direction
                        : props.data.direction,
                words,
                phrases: Array.from({ length: times }, () => words).flat(),
            };
        })
        .filter((row) => row.words.length);
});

const vars = computed(() => ({
    '--band-ink':
        props.data.text_color ||
        (props.dark ? '#fff' : 'var(--color-site-ink)'),
    '--band-dot': props.data.dot_color || 'var(--color-site-red)',
    '--band-size': `${props.data.font_size}px`,
    '--band-size-sm': `${props.data.font_size_mobile}px`,
    '--band-size-md': `${Math.round((props.data.font_size + props.data.font_size_mobile) / 2)}px`,
}));

const glass = computed(() =>
    props.data.glass
        ? {
              backgroundColor: `rgb(255 255 255 / ${props.data.glass_opacity}%)`,
              backdropFilter: `blur(${props.data.glass_blur}px)`,
              WebkitBackdropFilter: `blur(${props.data.glass_blur}px)`,
          }
        : {},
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
    <template v-if="rows.length">
        <div
            v-if="
                data.background_color ||
                data.background_image ||
                data.overlay_color
            "
            aria-hidden="true"
            class="absolute inset-0 -z-10 overflow-hidden"
            :style="{ backgroundColor: data.background_color || undefined }"
        >
            <img
                v-if="data.background_image"
                :src="data.background_image.url"
                alt=""
                loading="lazy"
                class="absolute inset-0 size-full object-cover"
            />
            <div
                v-if="data.overlay_color"
                class="absolute inset-0"
                :style="{
                    backgroundColor: data.overlay_color,
                    opacity: data.overlay_opacity / 100,
                }"
            />
        </div>
        <div
            ref="root"
            :style="[vars, glass]"
            class="flex flex-col gap-1 overflow-hidden select-none sm:gap-2"
            :class="
                data.glass
                    ? 'border-y border-white/40 py-4 shadow-lg sm:py-6'
                    : ''
            "
        >
            <p class="sr-only">
                {{ rows.flatMap((r) => r.words).join(', ') }}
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
                            class="text-(length:--band-size-sm) leading-[1.05] font-extrabold tracking-[-0.02em] whitespace-nowrap sm:text-(length:--band-size-md) lg:text-(length:--band-size)"
                            :style="{ textTransform: data.text_transform }"
                            :class="
                                outlined(row.style, i)
                                    ? 'text-transparent [-webkit-text-stroke:2px_var(--band-ink)] [paint-order:stroke_fill]'
                                    : 'text-(--band-ink)'
                            "
                            >{{ phrase }}</span
                        >
                        <span
                            class="mx-5 size-2.5 shrink-0 rounded-full bg-(--band-dot) sm:mx-8 sm:size-3.5"
                        />
                    </template>
                </div>
            </div>
        </div>
    </template>
</template>
