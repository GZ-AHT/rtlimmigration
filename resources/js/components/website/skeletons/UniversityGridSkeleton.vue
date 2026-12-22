<script setup lang="ts">
import SkeletonBlock from './SkeletonBlock.vue';

withDefaults(defineProps<{ count?: number }>(), {
    count: 6,
});
</script>

<template>
    <ul
        class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3"
        role="status"
        aria-label="Loading universities"
    >
        <li v-for="n in count" :key="n">
            <div
                class="flex h-full flex-col rounded-[20px] bg-site-sand p-3"
                aria-hidden="true"
            >
                <SkeletonBlock class="h-[170px] w-full rounded-[12px]!" />
                <div class="flex flex-1 flex-col px-[10px] pt-5 pb-3">
                    <SkeletonBlock class="h-3 w-28" />
                    <SkeletonBlock class="mt-3 h-6 w-4/5" />
                    <SkeletonBlock class="mt-3 h-3.5 w-full" />
                    <SkeletonBlock class="mt-1.5 h-3.5 w-2/3" />
                </div>
            </div>
        </li>
    </ul>
</template>
