<script setup lang="ts">
/** How far the current file has been sent, and which file of how many. */
defineProps<{
    name: string;
    percent: number;
    current: number;
    total: number;
}>();
</script>

<template>
    <div class="rounded-md border border-border p-3 text-[13px]">
        <div class="mb-1.5 flex items-center justify-between gap-3">
            <span class="min-w-0 truncate">
                <b v-if="total > 1">{{ current }} of {{ total }}: </b>{{ name }}
            </span>
            <b class="shrink-0 tabular-nums">{{ percent }}%</b>
        </div>
        <div
            class="h-2.5 overflow-hidden rounded-full bg-muted"
            role="progressbar"
            :aria-valuenow="percent"
            aria-valuemin="0"
            aria-valuemax="100"
            :aria-label="`Uploading ${name}`"
        >
            <div
                class="h-full rounded-full bg-primary transition-[width]"
                :style="{ width: `${percent}%` }"
            />
        </div>
        <p v-if="percent >= 100" class="mt-1.5 text-muted-foreground">
            Sent. Saving the file…
        </p>
    </div>
</template>
