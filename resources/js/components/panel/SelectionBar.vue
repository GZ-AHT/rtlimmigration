<script setup lang="ts">
import { computed } from 'vue';
import { Checkbox } from '@/components/ui/checkbox';

/** "Select all" for the rows on this page, with the actions for the ticked ones. */
const props = defineProps<{ count: number; all: boolean }>();
const emit = defineEmits<{ toggleAll: [on: boolean] }>();

const state = computed(() =>
    props.all ? true : props.count > 0 ? 'indeterminate' : false,
);
</script>

<template>
    <div class="flex min-h-12 flex-wrap items-center gap-2 border-b px-4 py-2">
        <label class="mr-auto flex items-center gap-3 text-[13px]">
            <Checkbox
                :model-value="state"
                @update:model-value="emit('toggleAll', !all)"
            />
            {{ count > 0 ? `${count} selected` : 'Select all' }}
        </label>
        <slot v-if="count > 0" />
    </div>
</template>
