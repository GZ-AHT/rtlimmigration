<script setup lang="ts">
import SkeletonBlock from './SkeletonBlock.vue';
</script>

<template>
    <section
        class="bg-site-surface py-14 max-sm:py-10 lg:py-16"
        role="status"
        aria-label="Loading world map"
    >
        <div class="site-container" aria-hidden="true">
            <SkeletonBlock class="h-4 w-40 rounded-full!" />
            <SkeletonBlock class="mt-3 h-9 w-72 max-w-full" />
            <SkeletonBlock class="mt-8 aspect-[16/8] w-full rounded-[20px]!" />
        </div>
    </section>
</template>
