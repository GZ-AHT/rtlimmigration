<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import FormField from '@/components/panel/FormField.vue';
import PageHeader from '@/components/panel/PageHeader.vue';
import PanelCard from '@/components/panel/PanelCard.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { widgetSettings } from '@/routes/admin/chat';
import { update } from '@/routes/admin/chat/widget-settings';

/** Live Chat → Chat widget: the ON/OFF switch and where the floating chat button sits. */
type Position = { side: 'left' | 'right'; x: number; y: number };

const props = defineProps<{
    enabled: boolean;
    position: Position;
    limits: { x: number; y: number };
    defaults: Position;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Chat widget', href: widgetSettings() }],
    },
});

const form = reactive({
    enabled: props.enabled,
    side: props.position.side,
    x: props.position.x,
    y: props.position.y,
});
const saving = ref(false);
const errors = ref<Record<string, string>>({});

const clamp = (value: number, max: number) =>
    Math.max(0, Math.min(max, Math.round(Number(value) || 0)));

// A small screen to show where the button will be (the preview is 220 x 140 for a 1366 x 800 screen).
const preview = computed(() => ({
    [form.side]: `${(clamp(form.x, props.limits.x) / 1366) * 220}px`,
    bottom: `${(clamp(form.y, props.limits.y) / 800) * 140}px`,
}));

function reset(): void {
    form.side = props.defaults.side;
    form.x = props.defaults.x;
    form.y = props.defaults.y;
}

function save(): void {
    router.put(
        update.url(),
        {
            enabled: form.enabled,
            side: form.side,
            x: clamp(form.x, props.limits.x),
            y: clamp(form.y, props.limits.y),
        },
        {
            preserveScroll: true,
            onStart: () => (saving.value = true),
            onFinish: () => (saving.value = false),
            onSuccess: () => (errors.value = {}),
            onError: (e) => (errors.value = e),
        },
    );
}
</script>

<template>
    <Head title="Chat widget" />

    <PageHeader
        eyebrow="Live Chat"
        title="Chat widget"
        description="The round chat button at the bottom of the student, counselor and admin dashboards."
    />

    <form class="flex max-w-3xl flex-col gap-4" @submit.prevent="save">
        <PanelCard title="Enable floating chat">
            <div class="flex items-start justify-between gap-4">
                <div class="text-[13px] text-muted-foreground">
                    <p>
                        When on, people can open their chats from any page
                        without leaving it, and see how many messages are
                        waiting. It uses the same conversations and unread
                        counts as the Live Chat pages.
                    </p>
                    <p class="mt-2">
                        The Chat menu in the left sidebar always stays
                        available, whichever way this is set.
                    </p>
                </div>
                <button
                    type="button"
                    role="switch"
                    :aria-checked="form.enabled"
                    aria-label="Enable floating chat"
                    class="relative mt-0.5 inline-flex h-7 w-[50px] shrink-0 items-center rounded-full transition-colors focus-visible:ring-4 focus-visible:ring-primary/30 focus-visible:outline-none"
                    :class="
                        form.enabled ? 'bg-primary' : 'bg-muted-foreground/40'
                    "
                    @click="form.enabled = !form.enabled"
                >
                    <span
                        class="inline-block size-6 rounded-full bg-white shadow transition-transform"
                        :class="
                            form.enabled
                                ? 'translate-x-[24px]'
                                : 'translate-x-[2px]'
                        "
                    />
                </button>
            </div>
            <p class="mt-4 text-[13px] font-semibold">
                Floating chat is {{ form.enabled ? 'ON' : 'OFF' }}
            </p>
        </PanelCard>

        <PanelCard
            title="Button position"
            description="Where the chat button sits on every dashboard. The chat panel opens just above it. On a phone the panel always fills the screen."
        >
            <div class="grid gap-6 sm:grid-cols-[minmax(0,1fr)_240px]">
                <div class="flex flex-col gap-4">
                    <fieldset>
                        <legend class="mb-1.5 text-[13px] font-semibold">
                            Side of the screen
                        </legend>
                        <div class="flex gap-2">
                            <label
                                v-for="s in ['left', 'right'] as const"
                                :key="s"
                                class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-[13px] capitalize has-[:checked]:border-primary has-[:checked]:bg-primary/5"
                            >
                                <input
                                    v-model="form.side"
                                    type="radio"
                                    name="side"
                                    :value="s"
                                    class="accent-[var(--primary)]"
                                />
                                {{ s }}
                            </label>
                        </div>
                    </fieldset>
                    <FormField
                        :label="`Distance from the ${form.side} edge (px)`"
                        :error="errors.x"
                        :hint="`0 to ${limits.x}. A bigger number moves the button toward the middle.`"
                    >
                        <template #default="{ id }">
                            <Input
                                :id="id"
                                v-model.number="form.x"
                                type="number"
                                min="0"
                                :max="limits.x"
                            />
                        </template>
                    </FormField>
                    <FormField
                        label="Distance from the bottom (px)"
                        :error="errors.y"
                        :hint="`0 to ${limits.y}. A bigger number moves the button up.`"
                    >
                        <template #default="{ id }">
                            <Input
                                :id="id"
                                v-model.number="form.y"
                                type="number"
                                min="0"
                                :max="limits.y"
                            />
                        </template>
                    </FormField>
                </div>

                <div>
                    <p class="mb-1.5 text-[13px] font-semibold">Preview</p>
                    <div
                        class="relative h-[140px] w-[220px] overflow-hidden rounded-lg border bg-muted"
                        aria-hidden="true"
                    >
                        <span class="absolute inset-x-0 top-0 h-3 bg-card" />
                        <span
                            class="absolute top-3 bottom-0 left-0 w-8 bg-card"
                        />
                        <span
                            class="absolute size-[10px] rounded-full bg-primary shadow"
                            :style="preview"
                        />
                    </div>
                </div>
            </div>
            <Button
                type="button"
                variant="ghost"
                size="sm"
                class="mt-4"
                @click="reset"
            >
                Reset to default
            </Button>
        </PanelCard>

        <div>
            <Button type="submit" :disabled="saving">
                {{ saving ? 'Saving…' : 'Save settings' }}
            </Button>
        </div>
    </form>
</template>
