<script setup lang="ts">
import { computed } from 'vue';
import SelectInput from '@/components/panel/SelectInput.vue';
import { Input } from '@/components/ui/input';
import { formatDate } from '@/lib/format';
import { dateKey, timeSlots } from '@/lib/timeSlots';

/**
 * One-tap day shortcuts, a date box and a time list. The model is the
 * visitor's local time as "YYYY-MM-DDTHH:mm", or '' when no date is chosen.
 * Convert it with localToIso() before sending it to the server.
 */
const props = defineProps<{
    mode: 'past' | 'future';
    shortcuts: { label: string; days: number | null }[];
    id?: string;
    invalid?: boolean;
    describedBy?: string;
}>();

const model = defineModel<string>({ default: '' });

const date = computed(() => model.value.slice(0, 10));

const today = computed(() => dateKey(0));

const slots = computed(() => timeSlots(date.value, props.mode));

/** Keeps the chosen time if the new day allows it, else picks a sensible one. */
function chooseDate(next: string): void {
    if (!next) {
        model.value = '';

        return;
    }

    const options = timeSlots(next, props.mode).map((slot) => slot.value);
    const current = model.value.slice(11);
    const preferred =
        props.mode === 'future' ? '10:00' : options[options.length - 1];
    const time =
        [current, preferred].find((value) => options.includes(value)) ??
        options[0];

    model.value = time ? `${next}T${time}` : '';
}

const time = computed({
    get: () => model.value.slice(11),
    set: (value: string) => (model.value = `${date.value}T${value}`),
});

function isActive(days: number | null): boolean {
    return days === null ? !model.value : date.value === dateKey(days);
}

const summary = computed(() => {
    if (!model.value) {
        return '';
    }

    return formatDate(new Date(model.value), {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        hour: 'numeric',
        minute: '2-digit',
    });
});
</script>

<template>
    <div class="flex flex-col gap-2">
        <div class="flex flex-wrap gap-1.5">
            <button
                v-for="shortcut in shortcuts"
                :key="shortcut.label"
                type="button"
                :aria-pressed="isActive(shortcut.days)"
                class="rounded-full border px-3 py-1.5 text-xs font-semibold"
                :class="
                    isActive(shortcut.days)
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'bg-card text-secondary-foreground hover:border-primary hover:text-primary'
                "
                @click="
                    chooseDate(
                        shortcut.days === null ? '' : dateKey(shortcut.days),
                    )
                "
            >
                {{ shortcut.label }}
            </button>
        </div>
        <div class="grid grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)] gap-2">
            <Input
                :id="id"
                type="date"
                :model-value="date"
                :min="mode === 'future' ? today : undefined"
                :max="mode === 'past' ? today : undefined"
                :aria-invalid="invalid"
                :aria-describedby="describedBy"
                @update:model-value="(value) => chooseDate(String(value))"
            />
            <SelectInput
                v-model="time"
                label="Time"
                :options="slots"
                :placeholder="date ? undefined : 'Time'"
                :disabled="!date"
                :invalid="invalid"
            />
        </div>
        <p v-if="summary" class="text-xs font-semibold" aria-live="polite">
            {{ summary }}
        </p>
    </div>
</template>
