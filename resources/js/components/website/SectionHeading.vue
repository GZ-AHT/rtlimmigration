<script setup lang="ts">
import { vScrollAnim } from '@/lib/scrollAnimation';

/**
 * The section heading: red label pill, large heading with a red bar under
 * it, muted introduction. Line breaks typed in the CMS are kept.
 */
withDefaults(
    defineProps<{
        eyebrow?: string;
        title?: string;
        titleAccent?: string;
        description?: string;
        dark?: boolean;
        as?: 'h1' | 'h2';
    }>(),
    { as: 'h2' },
);
</script>

<template>
    <div>
        <p
            v-if="eyebrow"
            v-scroll-anim="{ role: 'eyebrow' }"
            class="site-eyebrow"
        >
            {{ eyebrow }}
        </p>
        <component
            :is="as"
            v-if="title"
            v-scroll-anim="{ role: 'heading' }"
            class="site-title mt-3 break-words whitespace-pre-line"
            :class="dark ? 'text-white' : 'text-site-ink'"
        >
            {{ title
            }}<span
                v-if="titleAccent"
                :class="dark ? 'text-site-coral' : 'text-site-red'"
            >
                {{ titleAccent }}</span
            >
        </component>
        <p
            v-if="description"
            v-scroll-anim="{ role: 'description' }"
            class="site-lead mt-4 max-w-[960px] whitespace-pre-line"
            :class="dark ? 'text-site-on-dark' : 'text-site-muted'"
        >
            {{ description }}
        </p>
    </div>
</template>
