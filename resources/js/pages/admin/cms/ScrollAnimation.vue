<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import SortableList from '@/components/cms/SortableList.vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import ConfirmDialog from '@/components/panel/ConfirmDialog.vue';
import FormField from '@/components/panel/FormField.vue';
import PageHeader from '@/components/panel/PageHeader.vue';
import PanelCard from '@/components/panel/PanelCard.vue';
import PanelTabs from '@/components/panel/PanelTabs.vue';
import SelectInput from '@/components/panel/SelectInput.vue';
import StatusBadge from '@/components/panel/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import NewsTicker from '@/components/website/NewsTicker.vue';
import {
    buildPlan,
    previewKeyframes,
    splitLetters,
    unsplitLetters,
} from '@/lib/scrollAnimation';
import type {
    AnimationRole,
    ScrollAnimationConfig,
    SectionAnimation,
} from '@/lib/scrollAnimation';
import { clone } from '@/lib/clone';
import { edit, update } from '@/routes/admin/cms/scroll-animation';
import {
    destroy,
    reorder,
    store,
    update as updateMessage,
} from '@/routes/admin/cms/scroll-animation/messages';

type Message = { id: number; text: string; url: string; is_active: boolean };
type SectionMeta = { key: string; label: string; elements: AnimationRole[] };
type Limits = Record<'speed' | 'delay' | 'distance', [number, number]>;

const props = defineProps<{
    config: ScrollAnimationConfig;
    messages: Message[];
    sections: SectionMeta[];
    limits: Limits;
}>();
defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Scroll animation', href: edit() }],
    },
});

const TYPE_OPTIONS = [
    { value: 'slide', label: 'Slide' },
    { value: 'reveal', label: 'Reveal' },
    { value: 'marquee', label: 'Marquee (drifts as you scroll)' },
    { value: 'letters', label: 'Letter by letter (headings)' },
];
const DIRECTION_OPTIONS = [
    { value: 'alternate', label: 'Alternate between sections' },
    { value: 'left_to_right', label: 'Left to right' },
    { value: 'right_to_left', label: 'Right to left' },
];
const ELEMENT_LABELS: Record<AnimationRole, string> = {
    eyebrow: 'Small heading',
    heading: 'Heading',
    description: 'Intro text',
    body: 'Cards and items',
};

const tab = ref('animations');
const tabs = [
    { key: 'animations', label: 'Animations' },
    { key: 'sections', label: 'Sections' },
    { key: 'ticker', label: 'News ticker' },
];

// ---- Settings form (saved with one button) ----
const form = useForm(clone(props.config));

function nullableNumber(value: unknown): number | null {
    return value === '' || value === null || value === undefined
        ? null
        : Number(value);
}

function save(): void {
    form.transform((data) => ({
        ...data,
        speed: Number(data.speed),
        delay: Number(data.delay),
        distance: Number(data.distance),
        sections: Object.fromEntries(
            Object.entries(data.sections).map(([key, s]) => [
                key,
                {
                    ...s,
                    type: s.type || null,
                    direction: s.direction || null,
                    speed: nullableNumber(s.speed),
                    delay: nullableNumber(s.delay),
                    distance: nullableNumber(s.distance),
                },
            ]),
        ),
        // Messages are saved on their own; leave them out of the settings.
        ticker: { ...data.ticker, messages: undefined },
    })).put(update().url, {
        preserveScroll: true,
        onError: () => toast.error('Check the highlighted fields.'),
    });
}

function section(key: string): SectionAnimation {
    return form.sections[key];
}

const openSection = ref<string | null>(null);

function setElement(key: string, element: AnimationRole, on: boolean): void {
    section(key).elements[element] = on;
}

function enabledCount(): number {
    return Object.values(form.sections).filter((s) => s.enabled).length;
}

function resetSection(key: string): void {
    Object.assign(section(key), {
        type: null,
        direction: null,
        speed: null,
        delay: null,
        distance: null,
    });
}

// ---- Preview (uses the unsaved form, so nothing is published) ----
const previewKey = ref('__global');
const previewOptions = computed(() => [
    { value: '__global', label: 'Global defaults' },
    ...props.sections.map((s) => ({ value: s.key, label: s.label })),
]);
const stage = ref<HTMLElement | null>(null);
let running: Animation[] = [];

function effective() {
    const rule =
        previewKey.value === '__global' ? null : section(previewKey.value);

    return {
        off: !form.enabled || (rule !== null && !rule.enabled),
        settings: {
            type: rule?.type || form.type,
            direction: rule?.direction || form.direction,
            speed: nullableNumber(rule?.speed) ?? Number(form.speed),
            delay: nullableNumber(rule?.delay) ?? Number(form.delay),
            distance: nullableNumber(rule?.distance) ?? Number(form.distance),
        },
    };
}

function stopPreview(): void {
    running.forEach((a) => a.cancel());
    running = [];
}

function play(): void {
    stopPreview();
    const root = stage.value;

    if (!root) {
        return;
    }

    root.querySelectorAll<HTMLElement>('[data-role=heading]').forEach(
        unsplitLetters,
    );

    const { off, settings } = effective();
    const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    root.querySelectorAll<HTMLElement>('[data-row]').forEach((row) => {
        const rowIndex = Number(row.dataset.row);

        row.querySelectorAll<HTMLElement>('[data-role]').forEach((el) => {
            if (off || still) {
                return;
            }

            const plan = buildPlan(
                settings,
                el.dataset.role as AnimationRole,
                rowIndex,
                Number(el.dataset.index ?? 0),
            );

            if (plan.type === 'letters' && el.dataset.role === 'heading') {
                const count = splitLetters(el);
                const stagger = Math.min(
                    34 / (850 / plan.duration),
                    900 / Math.max(count, 1),
                );
                el.querySelectorAll<HTMLElement>('[data-sa-char]').forEach(
                    (char, i) =>
                        running.push(
                            char.animate(previewKeyframes(plan), {
                                duration: plan.duration,
                                delay: plan.delay + i * stagger,
                                easing: 'cubic-bezier(0.16, 1, 0.3, 1)',
                                fill: 'backwards',
                            }),
                        ),
                );

                return;
            }

            if (plan.type === 'marquee') {
                const amplitude =
                    plan.distance * 0.6 * (plan.fromLeft ? 1 : -1);
                running.push(
                    el.animate(
                        [
                            { translate: `${-amplitude}px 0` },
                            { translate: `${amplitude}px 0` },
                        ],
                        {
                            duration: plan.duration * 4,
                            delay: plan.delay,
                            direction: 'alternate',
                            iterations: 2,
                            easing: 'ease-in-out',
                            fill: 'backwards',
                        },
                    ),
                );

                return;
            }

            running.push(
                el.animate(previewKeyframes(plan), {
                    duration: plan.duration,
                    delay: plan.delay,
                    easing: 'cubic-bezier(0.16, 1, 0.3, 1)',
                    fill: 'backwards',
                }),
            );
        });
    });
}

watch(previewKey, () => nextTick(play));
onBeforeUnmount(stopPreview);

// ---- Ticker messages ----
const list = ref<Message[]>([...props.messages]);
watch(
    () => props.messages,
    (v) => (list.value = [...v]),
);

const tickerPreview = computed(() => ({
    ...form.ticker,
    speed: Number(form.ticker.speed),
    enabled: true,
    messages: list.value
        .filter((m) => m.is_active)
        .map((m) => ({ text: m.text, url: m.url || null })),
}));

function saveOrder(next: Message[]): void {
    list.value = next;
    router.put(
        reorder().url,
        { order: next.map((m) => m.id) },
        {
            preserveScroll: true,
            onError: () => toast.error('Could not save the order.'),
        },
    );
}

const linkHint =
    'A full web address starting with https, or a page such as /contact.';
const editing = ref<Message | null>(null);
const open = ref(false);
const deleting = ref<Message | null>(null);
const messageForm = useForm({ text: '', url: '', is_active: true });

function openNew(): void {
    editing.value = null;
    messageForm.reset();
    messageForm.clearErrors();
    open.value = true;
}

function openEdit(m: Message): void {
    editing.value = m;
    Object.assign(messageForm, {
        text: m.text,
        url: m.url,
        is_active: m.is_active,
    });
    messageForm.clearErrors();
    open.value = true;
}

function saveMessage(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    };

    if (editing.value) {
        messageForm.put(updateMessage(editing.value.id).url, options);
    } else {
        messageForm.post(store().url, options);
    }
}

function toggleMessage(m: Message): void {
    router.put(
        updateMessage(m.id).url,
        { text: m.text, url: m.url, is_active: !m.is_active },
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head title="Scroll animation" />

    <PageHeader
        eyebrow="Website CMS"
        title="Scroll animation settings"
        description="Text that slides, reveals or drifts as visitors scroll, plus an optional news ticker. Changes appear on the website as soon as you save."
    >
        <template #actions>
            <StatusBadge
                v-if="form.isDirty"
                label="Unsaved changes"
                tone="warning"
            />
            <Button :disabled="form.processing || !form.isDirty" @click="save"
                ><AppIcon name="save" :size="18" /> Save settings</Button
            >
        </template>
    </PageHeader>

    <PanelTabs v-model="tab" :tabs="tabs" label="Scroll animation" />

    <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_420px]">
        <div class="flex min-w-0 flex-col gap-5">
            <!-- Animations -->
            <template v-if="tab === 'animations'">
                <PanelCard
                    title="Global settings"
                    description="Defaults for every animated section. A section can override them in the Sections tab."
                >
                    <label
                        class="mb-4 flex items-center gap-2 text-[13px] font-semibold"
                    >
                        <Checkbox
                            :model-value="form.enabled"
                            @update:model-value="
                                (v) => (form.enabled = v === true)
                            "
                        />
                        Scroll animations are on for the whole website
                    </label>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <FormField
                            v-slot="{ id }"
                            label="Animation type"
                            :error="form.errors.type"
                        >
                            <SelectInput
                                :id="id"
                                v-model="form.type"
                                :options="TYPE_OPTIONS"
                            />
                        </FormField>
                        <FormField
                            v-slot="{ id }"
                            label="Direction"
                            :error="form.errors.direction"
                        >
                            <SelectInput
                                :id="id"
                                v-model="form.direction"
                                :options="DIRECTION_OPTIONS"
                            />
                        </FormField>
                        <FormField
                            v-slot="{ id }"
                            :label="`Speed: ${Number(form.speed).toFixed(1)}×`"
                            :error="form.errors.speed"
                            hint="Higher is faster."
                        >
                            <input
                                :id="id"
                                v-model.number="form.speed"
                                type="range"
                                :min="limits.speed[0]"
                                :max="limits.speed[1]"
                                step="0.1"
                                class="w-full accent-primary"
                            />
                        </FormField>
                        <FormField
                            v-slot="{ id }"
                            :label="`Delay: ${form.delay} ms`"
                            :error="form.errors.delay"
                            hint="Wait before the animation starts."
                        >
                            <input
                                :id="id"
                                v-model.number="form.delay"
                                type="range"
                                :min="limits.delay[0]"
                                :max="limits.delay[1]"
                                step="50"
                                class="w-full accent-primary"
                            />
                        </FormField>
                        <FormField
                            v-slot="{ id }"
                            :label="`Distance: ${form.distance} px`"
                            :error="form.errors.distance"
                            hint="Subtle works best, 30 to 60 px."
                        >
                            <input
                                :id="id"
                                v-model.number="form.distance"
                                type="range"
                                :min="limits.distance[0]"
                                :max="limits.distance[1]"
                                step="4"
                                class="w-full accent-primary"
                            />
                        </FormField>
                    </div>
                    <p class="mt-4 text-[12px] text-muted-foreground">
                        <strong>Slide</strong> moves text in from the side while
                        fading it in. <strong>Reveal</strong> wipes it in from
                        the side. <strong>Marquee</strong> keeps the text
                        drifting sideways as it travels up the screen.
                        <strong>Letter by letter</strong> slides each letter of
                        a heading in one after another (other text slides).
                        Visitors who turn on “reduce motion” in their device
                        settings see no animation at all.
                    </p>
                </PanelCard>
            </template>

            <!-- Sections -->
            <PanelCard
                v-else-if="tab === 'sections'"
                :title="`Sections (${enabledCount()} of ${sections.length} animated)`"
                description="Turn animation on per section and choose which parts move. Leave a setting empty to use the global default."
            >
                <ul class="flex flex-col gap-2.5">
                    <li
                        v-for="s in sections"
                        :key="s.key"
                        class="rounded-lg border bg-card"
                    >
                        <div
                            class="flex flex-wrap items-center gap-3 px-3.5 py-3"
                        >
                            <label
                                class="flex min-w-0 flex-1 items-center gap-2.5 text-[13px] font-semibold"
                            >
                                <Checkbox
                                    :model-value="section(s.key).enabled"
                                    :aria-label="`Animate ${s.label}`"
                                    @update:model-value="
                                        (v) =>
                                            (section(s.key).enabled =
                                                v === true)
                                    "
                                />
                                <span
                                    :class="
                                        section(s.key).enabled
                                            ? ''
                                            : 'text-muted-foreground'
                                    "
                                    >{{ s.label }}</span
                                >
                            </label>
                            <StatusBadge
                                v-if="
                                    section(s.key).enabled &&
                                    (section(s.key).type ||
                                        section(s.key).direction ||
                                        section(s.key).speed ||
                                        section(s.key).delay ||
                                        section(s.key).distance)
                                "
                                label="Custom"
                                tone="info"
                            />
                            <button
                                type="button"
                                class="tiny-action"
                                :aria-expanded="openSection === s.key"
                                @click="
                                    openSection =
                                        openSection === s.key ? null : s.key
                                "
                            >
                                {{
                                    openSection === s.key
                                        ? 'Close'
                                        : 'Customise'
                                }}
                            </button>
                        </div>
                        <div
                            v-if="openSection === s.key"
                            class="grid gap-4 border-t px-3.5 py-4 sm:grid-cols-2"
                        >
                            <FormField v-slot="{ id }" label="Animation type">
                                <SelectInput
                                    :id="id"
                                    v-model="section(s.key).type as string"
                                    :options="TYPE_OPTIONS"
                                    placeholder="Global default"
                                />
                            </FormField>
                            <FormField v-slot="{ id }" label="Direction">
                                <SelectInput
                                    :id="id"
                                    v-model="section(s.key).direction as string"
                                    :options="DIRECTION_OPTIONS"
                                    placeholder="Global default"
                                />
                            </FormField>
                            <FormField
                                v-slot="{ id }"
                                label="Speed (×)"
                                :error="form.errors[`sections.${s.key}.speed`]"
                            >
                                <Input
                                    :id="id"
                                    v-model="section(s.key).speed as number"
                                    type="number"
                                    :min="limits.speed[0]"
                                    :max="limits.speed[1]"
                                    step="0.1"
                                    :placeholder="`Default ${form.speed}`"
                                />
                            </FormField>
                            <FormField
                                v-slot="{ id }"
                                label="Delay (ms)"
                                :error="form.errors[`sections.${s.key}.delay`]"
                            >
                                <Input
                                    :id="id"
                                    v-model="section(s.key).delay as number"
                                    type="number"
                                    :min="limits.delay[0]"
                                    :max="limits.delay[1]"
                                    step="50"
                                    :placeholder="`Default ${form.delay}`"
                                />
                            </FormField>
                            <FormField
                                v-slot="{ id }"
                                label="Distance (px)"
                                :error="
                                    form.errors[`sections.${s.key}.distance`]
                                "
                            >
                                <Input
                                    :id="id"
                                    v-model="section(s.key).distance as number"
                                    type="number"
                                    :min="limits.distance[0]"
                                    :max="limits.distance[1]"
                                    step="4"
                                    :placeholder="`Default ${form.distance}`"
                                />
                            </FormField>
                            <div class="flex flex-col gap-2">
                                <span
                                    class="text-xs font-bold text-secondary-foreground"
                                    >Animated parts</span
                                >
                                <label
                                    v-for="element in s.elements"
                                    :key="element"
                                    class="flex items-center gap-2 text-[13px]"
                                >
                                    <Checkbox
                                        :model-value="
                                            section(s.key).elements[element] !==
                                            false
                                        "
                                        @update:model-value="
                                            (v) =>
                                                setElement(
                                                    s.key,
                                                    element,
                                                    v === true,
                                                )
                                        "
                                    />
                                    {{ ELEMENT_LABELS[element] }}
                                </label>
                            </div>
                            <div class="flex items-end gap-2 sm:col-span-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="resetSection(s.key)"
                                    >Use global settings</Button
                                >
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="
                                        previewKey = s.key;
                                        tab = 'sections';
                                        nextTick(play);
                                    "
                                    >Preview this section</Button
                                >
                            </div>
                        </div>
                    </li>
                </ul>
            </PanelCard>

            <!-- Ticker -->
            <template v-else>
                <PanelCard
                    title="Ticker settings"
                    description="A thin bar of messages that loops across the page. It only shows while at least one message is active."
                >
                    <label
                        class="mb-4 flex items-center gap-2 text-[13px] font-semibold"
                    >
                        <Checkbox
                            :model-value="form.ticker.enabled"
                            @update:model-value="
                                (v) => (form.ticker.enabled = v === true)
                            "
                        />
                        Show the news ticker on the website
                    </label>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <FormField v-slot="{ id }" label="Position">
                            <SelectInput
                                :id="id"
                                v-model="form.ticker.position"
                                :options="[
                                    { value: 'top', label: 'Under the header' },
                                    {
                                        value: 'bottom',
                                        label: 'Above the footer',
                                    },
                                ]"
                            />
                        </FormField>
                        <FormField v-slot="{ id }" label="Direction">
                            <SelectInput
                                :id="id"
                                v-model="form.ticker.direction"
                                :options="[
                                    {
                                        value: 'right_to_left',
                                        label: 'Right to left',
                                    },
                                    {
                                        value: 'left_to_right',
                                        label: 'Left to right',
                                    },
                                ]"
                            />
                        </FormField>
                        <FormField
                            v-slot="{ id }"
                            :label="`Speed: ${form.ticker.speed} px per second`"
                            :error="form.errors['ticker.speed']"
                        >
                            <input
                                :id="id"
                                v-model.number="form.ticker.speed"
                                type="range"
                                min="20"
                                max="200"
                                step="5"
                                class="w-full accent-primary"
                            />
                        </FormField>
                        <FormField
                            v-slot="{ id }"
                            label="Label"
                            hint="Small tag before the messages. Leave empty for none."
                            :error="form.errors['ticker.label']"
                        >
                            <Input
                                :id="id"
                                v-model="form.ticker.label"
                                maxlength="30"
                            />
                        </FormField>
                    </div>
                    <label class="mt-4 flex items-center gap-2 text-[13px]">
                        <Checkbox
                            :model-value="form.ticker.pause_on_hover"
                            @update:model-value="
                                (v) => (form.ticker.pause_on_hover = v === true)
                            "
                        />
                        Pause while a visitor hovers over it
                    </label>
                </PanelCard>

                <PanelCard title="Messages">
                    <template #actions>
                        <Button size="sm" @click="openNew"
                            ><AppIcon name="add" :size="18" /> Add
                            message</Button
                        >
                    </template>
                    <p
                        v-if="list.length === 0"
                        class="py-6 text-center text-[13px] text-muted-foreground"
                    >
                        No messages yet.
                    </p>
                    <SortableList
                        :items="list"
                        label="Ticker messages"
                        @reorder="saveOrder"
                    >
                        <template #default="{ item }">
                            <div class="flex items-center gap-3 pr-2">
                                <div class="min-w-0 flex-1">
                                    <p
                                        class="truncate text-[13px] font-semibold"
                                        :class="
                                            item.is_active
                                                ? ''
                                                : 'text-muted-foreground line-through'
                                        "
                                    >
                                        {{ item.text }}
                                    </p>
                                    <p
                                        v-if="item.url"
                                        class="truncate text-[12px] text-muted-foreground"
                                    >
                                        {{ item.url }}
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    class="tiny-action"
                                    @click="toggleMessage(item)"
                                >
                                    {{ item.is_active ? 'Disable' : 'Enable' }}
                                </button>
                                <button
                                    type="button"
                                    class="tiny-action"
                                    @click="openEdit(item)"
                                >
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    class="tiny-action"
                                    @click="deleting = item"
                                >
                                    Delete
                                </button>
                            </div>
                        </template>
                    </SortableList>
                </PanelCard>
            </template>
        </div>

        <!-- Preview -->
        <PanelCard
            class="xl:sticky xl:top-20"
            :title="tab === 'ticker' ? 'Ticker preview' : 'Preview'"
            :description="
                tab === 'ticker'
                    ? 'Uses the settings and messages on this screen, saved or not.'
                    : 'Plays the unsaved settings on sample text. Nothing is published until you save.'
            "
        >
            <template v-if="tab === 'ticker'">
                <div
                    v-if="tickerPreview.messages.length"
                    class="overflow-hidden rounded-lg"
                >
                    <NewsTicker
                        :key="`${tickerPreview.direction}-${tickerPreview.speed}-${tickerPreview.messages.length}`"
                        :ticker="tickerPreview"
                    />
                </div>
                <p
                    v-else
                    class="py-6 text-center text-[13px] text-muted-foreground"
                >
                    Add an active message to preview the ticker.
                </p>
            </template>
            <template v-else>
                <div class="mb-3 flex gap-2">
                    <SelectInput
                        v-model="previewKey"
                        :options="previewOptions"
                        label="Preview as"
                    />
                    <Button type="button" variant="outline" @click="play"
                        ><AppIcon name="replay" :size="18" /> Play</Button
                    >
                </div>
                <p
                    v-if="
                        !form.enabled ||
                        (previewKey !== '__global' &&
                            !section(previewKey).enabled)
                    "
                    class="mb-3 rounded-lg bg-warning-soft px-3 py-2 text-[12px] text-warning"
                >
                    Animation is switched off here, so visitors see static text.
                </p>
                <div
                    ref="stage"
                    class="overflow-hidden rounded-lg border bg-white p-4 text-site-ink"
                >
                    <div
                        v-for="row in 2"
                        :key="row"
                        :data-row="row - 1"
                        class="py-3"
                        :class="row === 2 ? 'border-t' : ''"
                    >
                        <p
                            data-role="eyebrow"
                            class="text-[11px] font-semibold tracking-[0.06em] text-site-red uppercase"
                        >
                            Section {{ row }}
                        </p>
                        <h3
                            data-role="heading"
                            class="mt-2 text-[24px] leading-[1.1] font-bold tracking-[-0.02em]"
                        >
                            Your journey starts here
                        </h3>
                        <p
                            data-role="description"
                            class="mt-2 text-[14px] text-site-muted"
                        >
                            A short introduction that follows the heading.
                        </p>
                        <div class="mt-3 flex gap-2">
                            <span
                                v-for="n in 2"
                                :key="n"
                                data-role="body"
                                :data-index="n - 1"
                                class="rounded-lg bg-site-sand px-3 py-2 text-[12px] font-semibold"
                                >Card {{ n }}</span
                            >
                        </div>
                    </div>
                </div>
                <p class="mt-2 text-[12px] text-muted-foreground">
                    The two samples show how direction alternates between
                    sections.
                </p>
            </template>
        </PanelCard>
    </div>

    <Dialog v-model:open="open">
        <DialogContent class="rounded-[14px] sm:max-w-[520px]">
            <DialogHeader>
                <DialogTitle class="font-display text-xl font-extrabold">{{
                    editing ? 'Edit message' : 'Add message'
                }}</DialogTitle>
            </DialogHeader>
            <form class="flex flex-col gap-3.5" @submit.prevent="saveMessage">
                <FormField
                    v-slot="{ id, invalid }"
                    label="Message"
                    required
                    :error="messageForm.errors.text"
                >
                    <Input
                        :id="id"
                        v-model="messageForm.text"
                        maxlength="200"
                        :aria-invalid="invalid"
                    />
                </FormField>
                <FormField
                    v-slot="{ id }"
                    label="Link (optional)"
                    :hint="linkHint"
                    :error="messageForm.errors.url"
                >
                    <Input :id="id" v-model="messageForm.url" maxlength="500" />
                </FormField>
                <label class="flex items-center gap-2 text-[13px]">
                    <Checkbox
                        :model-value="messageForm.is_active"
                        @update:model-value="
                            (v) => (messageForm.is_active = v === true)
                        "
                    />
                    Shown on the website
                </label>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                        >Cancel</Button
                    >
                    <Button type="submit" :disabled="messageForm.processing"
                        >Save</Button
                    >
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <ConfirmDialog
        :open="deleting !== null"
        title="Delete this ticker message?"
        confirm-label="Delete"
        destructive
        @update:open="(v) => !v && (deleting = null)"
        @confirm="
            deleting &&
            router.delete(destroy(deleting.id).url, {
                preserveScroll: true,
                onFinish: () => (deleting = null),
            })
        "
    />
</template>
