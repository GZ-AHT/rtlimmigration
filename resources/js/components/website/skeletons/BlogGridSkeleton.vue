<script setup lang="ts">
import SkeletonBlock from './SkeletonBlock.vue';

withDefaults(defineProps<{ count?: number }>(), {
    count: 6,
});
</script>

<template>
    <ul
        class="mt-8 grid gap-6 md:grid-cols-2 lg:mt-[36px] lg:grid-cols-3 lg:gap-y-[30px]"
        role="status"
        aria-label="Loading articles"
    >
        <li v-for="n in count" :key="n">
            <div
                class="flex h-full flex-col overflow-hidden rounded-[8px] border border-site-line bg-white"
                aria-hidden="true"
            >
                <SkeletonBlock class="h-[192px] w-full rounded-none!" />
                <div class="flex flex-1 flex-col px-[22px] pt-[22px] pb-5">
                    <SkeletonBlock class="h-3 w-28" />
                    <SkeletonBlock class="mt-[15px] h-6 w-11/12" />
                    <SkeletonBlock class="mt-2 h-6 w-3/4" />
                    <SkeletonBlock class="mt-4 h-4 w-full" />
                    <SkeletonBlock class="mt-2 h-4 w-5/6" />
                    <SkeletonBlock class="mt-6 h-4 w-24" />
                </div>
            </div>
        </li>
    </ul>
</template>
