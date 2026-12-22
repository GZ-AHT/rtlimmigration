<script setup lang="ts">
import SkeletonBlock from './SkeletonBlock.vue';
</script>

<template>
    <div class="site-container py-6" role="status" aria-label="Loading section">
        <div class="flex flex-col gap-3" aria-hidden="true">
            <SkeletonBlock class="h-4 w-32 rounded-full!" />
            <SkeletonBlock class="h-9 w-full max-w-[420px]" />
            <SkeletonBlock class="h-4 w-full max-w-[540px]" />
        </div>
        <div
            class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3"
            aria-hidden="true"
        >
            <SkeletonBlock class="h-[220px] w-full rounded-[16px]!" />
            <SkeletonBlock class="h-[220px] w-full rounded-[16px]!" />
            <SkeletonBlock
                class="hidden h-[220px] w-full rounded-[16px]! lg:block"
            />
        </div>
    </div>
</template>
