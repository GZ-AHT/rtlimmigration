<script setup lang="ts">
import { computed } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import { ACCENT_BORDER, ACCENT_TILE, accentFor } from '@/lib/accent';
import { formatNumber } from '@/lib/format';
import type { Tone } from '@/types';

/** KPI tile from admin-demo.html (.stat). */
const props = withDefaults(
    defineProps<{
        label: string;
        value: number | string;
        icon: string;
        hint?: string;
        hintTone?: Tone;
    }>(),
    { hintTone: 'success' },
);

const formatted = computed(() =>
    typeof props.value === 'number' ? formatNumber(props.value) : props.value,
);

const accent = computed(() => accentFor(props.icon));

const hintClass: Record<Tone, string> = {
    success: 'text-success',
    warning: 'text-warning',
    danger: 'text-danger',
    info: 'text-info',
    neutral: 'text-muted-foreground',
};
</script>

<template>
    <div
        class="min-h-[112px] rounded-xl border border-t-[3px] bg-card p-3.5 shadow-panel transition-shadow hover:shadow-float sm:min-h-[126px] sm:px-5 sm:py-[18px]"
        :class="ACCENT_BORDER[accent]"
    >
        <div
            class="flex items-center justify-between gap-2 text-[13px] text-muted-foreground"
        >
            <span class="line-clamp-2 min-w-0 leading-tight">{{ label }}</span>
            <span
                class="grid size-[34px] shrink-0 place-items-center rounded-[9px]"
                :class="ACCENT_TILE[accent]"
            >
                <AppIcon :name="icon" :size="17" />
            </span>
        </div>
        <p
            class="mt-2 mb-1 font-display text-[25px] font-extrabold sm:text-[30px]"
        >
            {{ formatted }}
        </p>
        <p v-if="hint" class="text-[11px]" :class="hintClass[hintTone]">
            {{ hint }}
        </p>
    </div>
</template>
