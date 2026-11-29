<script setup lang="ts">
import { computed } from 'vue';
import AppDatePicker from '@/components/AppDatePicker.vue';
import { formatDate } from '@/lib/format';
import { dateKey, toDateValue } from '@/lib/dateValue';

/**
 * One-tap day shortcuts above a date and time picker. The model is the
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
// A function, not computed(): it must move on while the page stays open.
const now = (): string => toDateValue(new Date(), 'datetime');

/**
 * Keeps a chosen time if the new day allows it. Otherwise a follow-up starts at
 * 10:00 AM, and a contact at the present time of day.
 */
function chooseDay(days: number | null): void {
    if (days === null) {
        model.value = '';

        return;
    }

    const day = dateKey(days);
    const current = toDateValue(new Date(), 'time');
    const fallback = props.mode === 'future' ? '10:00' : current;
    const next = `${day}T${model.value.slice(11) || fallback}`;

    model.value =
        props.mode === 'past' && next > now() ? `${day}T${current}` : next;
}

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
                @click="chooseDay(shortcut.days)"
            >
                {{ shortcut.label }}
            </button>
        </div>
        <AppDatePicker
            :id="id"
            v-model="model"
            type="datetime"
            :min="mode === 'future' ? now() : undefined"
            :max="mode === 'past' ? now() : undefined"
            :invalid="invalid"
            :described-by="describedBy"
        />
        <p v-if="summary" class="text-xs font-semibold" aria-live="polite">
            {{ summary }}
        </p>
    </div>
</template>
