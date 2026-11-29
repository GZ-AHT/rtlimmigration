<script setup lang="ts">
import DatePicker from 'primevue/datepicker';
import { computed, onMounted, ref } from 'vue';
import { parseDateValue, toDateValue } from '@/lib/dateValue';
import type { DateValueType } from '@/lib/dateValue';

/**
 * The date and time field for the whole site (PrimeVue DatePicker). It takes and
 * returns the same strings as a native date, datetime-local or time input.
 */
const props = withDefaults(
    defineProps<{
        type?: DateValueType;
        min?: string;
        max?: string;
        id?: string;
        placeholder?: string;
        invalid?: boolean;
        disabled?: boolean;
        describedBy?: string;
        ariaLabel?: string;
        inputClass?: string;
    }>(),
    {
        type: 'date',
        min: undefined,
        max: undefined,
        id: undefined,
        placeholder: undefined,
        invalid: false,
        disabled: false,
        describedBy: undefined,
        ariaLabel: undefined,
        inputClass: 'h-10',
    },
);

const model = defineModel<string | null>({ default: '' });

const value = computed(() => parseDateValue(model.value));
const minDate = computed(() => parseDateValue(props.min) ?? undefined);
const maxDate = computed(() => {
    const date = parseDateValue(props.max);

    // A day given as the limit includes the whole of that day.
    if (date && props.max?.length === 10) {
        date.setHours(23, 59, 59, 999);
    }

    return date ?? undefined;
});

function update(next: unknown): void {
    if (next instanceof Date && !Number.isNaN(next.getTime())) {
        model.value = toDateValue(next, props.type);
    } else if (!next) {
        model.value = '';
    }
}

// In a popup window the calendar must stay inside it, or clicking a day closes it.
const root = ref<HTMLElement | null>(null);
const appendTo = ref<'body' | 'self'>('body');

onMounted(() => {
    appendTo.value = root.value?.closest('[role=dialog]') ? 'self' : 'body';
});

const placeholders: Record<DateValueType, string> = {
    date: 'Select date',
    datetime: 'Select date and time',
    time: 'Select time',
};
</script>

<template>
    <div ref="root" class="relative w-full min-w-0">
        <DatePicker
            :model-value="value"
            :input-id="id"
            :time-only="type === 'time'"
            :show-time="type === 'datetime'"
            hour-format="12"
            :step-minute="5"
            date-format="d M yy"
            :min-date="minDate"
            :max-date="maxDate"
            :placeholder="placeholder ?? placeholders[type]"
            :invalid="invalid"
            :disabled="disabled"
            :aria-label="ariaLabel"
            :append-to="appendTo"
            show-icon
            icon-display="input"
            :show-button-bar="type !== 'time'"
            :show-clear="type === 'time'"
            fluid
            class="w-full"
            :input-class="`w-full rounded-lg border border-border bg-card pr-9 pl-3 text-[13px] text-foreground shadow-none ${inputClass}`"
            :pt="{
                pcInputText: {
                    root: {
                        'aria-invalid': invalid || undefined,
                        'aria-describedby': describedBy,
                    },
                },
            }"
            @update:model-value="update"
        />
    </div>
</template>
