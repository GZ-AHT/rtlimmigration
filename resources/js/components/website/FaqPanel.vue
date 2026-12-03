<script setup lang="ts">
/**
 * An FAQ answer that opens and closes smoothly: the row height animates from
 * 0 to its natural height (grid-template-rows 0fr to 1fr, so no measuring
 * and no jumps) while the text fades. Closed answers are hidden from the
 * keyboard and screen readers. With "reduce motion" it switches instantly.
 */
defineProps<{
    open: boolean;
    id: string;
    labelledby: string;
    /** Padding and text styles for the answer itself. */
    innerClass?: string;
}>();
</script>

<template>
    <div
        :id="id"
        role="region"
        :aria-labelledby="labelledby"
        :aria-hidden="!open"
        :inert="open ? undefined : true"
        class="grid transition-[grid-template-rows,opacity] duration-[350ms] ease-[cubic-bezier(0.16,1,0.3,1)] motion-reduce:transition-none"
        :class="
            open ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'
        "
    >
        <div class="min-h-0 overflow-hidden">
            <div :class="innerClass">
                <slot />
            </div>
        </div>
    </div>
</template>
