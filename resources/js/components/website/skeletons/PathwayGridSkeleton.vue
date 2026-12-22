<script setup lang="ts">
import SkeletonBlock from './SkeletonBlock.vue';

withDefaults(defineProps<{ count?: number }>(), {
    count: 6,
});
</script>

<template>
    <div
        class="grid gap-6 max-sm:gap-4 sm:grid-cols-2 lg:grid-cols-3"
        role="status"
        aria-label="Loading pathways"
    >
        <div
            v-for="n in count"
            :key="n"
            class="flex h-full flex-col rounded-[20px] bg-site-sand p-3"
            aria-hidden="true"
        >
            <SkeletonBlock
                class="h-[190px] w-full rounded-[12px]! max-sm:h-[150px]"
            />
            <div class="flex flex-1 flex-col px-[10px] pt-5 pb-3">
                <SkeletonBlock class="h-3 w-32" />
                <SkeletonBlock class="mt-3 h-6 w-5/6" />
                <SkeletonBlock class="mt-2 h-6 w-2/3" />
                <SkeletonBlock class="mt-4 h-3.5 w-full" />
                <SkeletonBlock class="mt-1.5 h-3.5 w-4/5" />
            </div>
        </div>
    </div>
</template>
