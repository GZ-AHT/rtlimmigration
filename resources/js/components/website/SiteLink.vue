<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { APPLY_LINK, openApplyPopup } from '@/composables/useApplyPopup';
import {
    CONSULTATION_LINK,
    openConsultationBooking,
} from '@/composables/useConsultationBooking';
import { isInternal } from '@/composables/useSite';

/**
 * A website link from CMS data: Inertia navigation for site paths, a plain
 * anchor for #anchors, mailto:, tel: and other sites (new tab for those),
 * and a button for the video consultation booking or application popups.
 */
const props = defineProps<{ href: string; newTab?: boolean }>();

const internal = computed(() => isInternal(props.href) && !props.newTab);
const external = computed(() => /^https?:\/\//i.test(props.href));
</script>

<template>
    <button
        v-if="href === CONSULTATION_LINK || href === APPLY_LINK"
        type="button"
        class="cursor-pointer"
        aria-haspopup="dialog"
        @click="
            href === APPLY_LINK ? openApplyPopup() : openConsultationBooking()
        "
    >
        <slot />
    </button>
    <Link v-else-if="internal" :href="href"><slot /></Link>
    <a
        v-else
        :href="href"
        :target="newTab || external ? '_blank' : undefined"
        :rel="newTab || external ? 'noopener noreferrer' : undefined"
        ><slot
    /></a>
</template>
