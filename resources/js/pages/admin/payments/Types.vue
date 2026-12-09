<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import SortableList from '@/components/cms/SortableList.vue';
import ConfirmDialog from '@/components/panel/ConfirmDialog.vue';
import EmptyState from '@/components/panel/EmptyState.vue';
import FormField from '@/components/panel/FormField.vue';
import PageHeader from '@/components/panel/PageHeader.vue';
import SelectInput from '@/components/panel/SelectInput.vue';
import PanelCard from '@/components/panel/PanelCard.vue';
import StatusBadge from '@/components/panel/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import {
    destroy,
    index,
    reorder,
    store,
    update,
} from '@/routes/admin/payment-types';
import type { Option } from '@/types';

type PaymentType = {
    id: number;
    name: string;
    description: string | null;
    default_amount: string | null;
    default_amount_label: string | null;
    generate_on_file_open: boolean;
    receipt_line: string;
    is_active: boolean;
    in_use: boolean;
};

const props = defineProps<{
    types: PaymentType[];
    receiptRows: Option[];
}>();

// Local copy so a dragged row moves at once, before the server answers.
const list = ref([...props.types]);
watch(
    () => props.types,
    (types) => (list.value = [...types]),
);

defineOptions({
    layout: { breadcrumbs: [{ title: 'Payment types', href: index() }] },
});

const editing = ref<PaymentType | null>(null);
const deleting = ref<PaymentType | null>(null);
const form = useForm({
    name: '',
    description: '',
    default_amount: '',
    generate_on_file_open: false,
    receipt_line: '',
    is_active: true,
});

// The server validates a slug derived from the name; show either error.
const nameError = computed(
    () =>
        form.errors.name ??
        (form.errors as Record<string, string | undefined>).slug,
);

function edit(type: PaymentType): void {
    editing.value = type;
    form.clearErrors();
    form.name = type.name;
    form.description = type.description ?? '';
    form.default_amount = type.default_amount ?? '';
    form.generate_on_file_open = type.generate_on_file_open;
    form.receipt_line = type.receipt_line;
    form.is_active = type.is_active;
}

function cancelEdit(): void {
    editing.value = null;
    form.reset();
    form.clearErrors();
}

function submit(): void {
    form.transform((d) => ({
        ...d,
        description: d.description || null,
        default_amount: d.default_amount || null,
        receipt_line: d.receipt_line || null,
    })).submit(editing.value ? update(editing.value.id) : store(), {
        preserveScroll: true,
        onSuccess: cancelEdit,
    });
}

function saveOrder(items: PaymentType[]): void {
    list.value = items;
    router.put(
        reorder().url,
        { order: items.map((t) => t.id) },
        {
            preserveScroll: true,
            preserveState: true,
            onError: () => {
                list.value = [...props.types];
                toast.error('Could not save the new order.');
            },
        },
    );
}

function remove(): void {
    if (!deleting.value) {
        return;
    }

    router.delete(destroy(deleting.value.id).url, {
        preserveScroll: true,
        onError: (e) => toast.error(Object.values(e)[0] ?? 'Could not delete.'),
        onFinish: () => (deleting.value = null),
    });
}
</script>

<template>
    <Head title="Payment types" />

    <PageHeader
        eyebrow="Payment & accounts"
        title="Payment types"
        description="The fees that can be raised against a student. Set a default amount to pre-fill new payment requests. Drag to change the order they are listed in."
    />

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1.8fr)_minmax(300px,1fr)]">
        <PanelCard class="self-start">
            <EmptyState
                v-if="list.length === 0"
                title="No payment types yet"
                icon="inbox"
            />
            <SortableList
                v-else
                :items="list"
                label="Payment types"
                @reorder="saveOrder"
            >
                <template #default="{ item }">
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                        <div class="min-w-0 flex-1 basis-40">
                            <span
                                class="block text-[13px] font-semibold text-foreground"
                                >{{ item.name }}</span
                            >
                            <span
                                v-if="item.description"
                                class="block text-[11px] text-muted-foreground"
                                >{{ item.description }}</span
                            >
                            <span
                                class="block text-[11px] text-muted-foreground"
                                >Receipt row:
                                {{
                                    receiptRows.find(
                                        (r) => r.value === item.receipt_line,
                                    )?.label ?? 'Others'
                                }}</span
                            >
                            <StatusBadge
                                v-if="item.generate_on_file_open"
                                class="mt-1"
                                :label="
                                    item.default_amount
                                        ? 'Raised when a file opens'
                                        : 'On file open: needs an amount'
                                "
                                :tone="item.default_amount ? 'info' : 'warning'"
                            />
                        </div>
                        <b
                            v-if="item.default_amount_label"
                            class="text-[13px] text-foreground"
                            >{{ item.default_amount_label }}</b
                        >
                        <span v-else class="text-[13px] text-muted-foreground"
                            >Not set</span
                        >
                        <StatusBadge
                            :label="item.is_active ? 'Active' : 'Inactive'"
                            :tone="item.is_active ? 'success' : 'neutral'"
                        />
                        <div class="inline-flex gap-1.5">
                            <button
                                type="button"
                                class="tiny-action"
                                @click="edit(item)"
                            >
                                Edit
                            </button>
                            <button
                                v-if="!item.in_use"
                                type="button"
                                class="tiny-action"
                                @click="deleting = item"
                            >
                                Delete
                            </button>
                        </div>
                    </div>
                </template>
            </SortableList>
        </PanelCard>

        <PanelCard
            :title="editing ? `Edit ${editing.name}` : 'Add payment type'"
            class="self-start"
        >
            <form
                class="flex flex-col gap-3.5"
                novalidate
                @submit.prevent="submit"
            >
                <FormField
                    v-slot="{ id, invalid }"
                    label="Name"
                    required
                    :error="nameError"
                >
                    <Input
                        :id="id"
                        v-model="form.name"
                        :aria-invalid="invalid"
                    />
                </FormField>
                <FormField
                    v-slot="{ id, invalid }"
                    label="Description"
                    :error="form.errors.description"
                >
                    <Input
                        :id="id"
                        v-model="form.description"
                        :aria-invalid="invalid"
                    />
                </FormField>
                <FormField
                    v-slot="{ id, invalid, describedBy }"
                    label="Default amount (BDT)"
                    hint="Optional. Leave empty to enter the amount each time."
                    :error="form.errors.default_amount"
                >
                    <Input
                        :id="id"
                        v-model="form.default_amount"
                        inputmode="decimal"
                        placeholder="e.g. 5000"
                        :aria-invalid="invalid"
                        :aria-describedby="describedBy"
                    />
                </FormField>
                <FormField
                    v-slot="{ id, invalid, describedBy }"
                    label="Money receipt row"
                    hint="The row filled on the receipt when this fee is paid."
                    :error="form.errors.receipt_line"
                >
                    <SelectInput
                        :id="id"
                        v-model="form.receipt_line"
                        :options="receiptRows"
                        placeholder="Others"
                        :invalid="invalid"
                        :described-by="describedBy"
                    />
                </FormField>
                <label class="flex items-start gap-2.5 text-[13px]">
                    <Checkbox
                        class="mt-0.5"
                        :model-value="form.generate_on_file_open"
                        @update:model-value="
                            (v) => (form.generate_on_file_open = v === true)
                        "
                    />
                    <span>
                        Raise automatically when a student file is opened
                        <span class="block text-xs text-muted-foreground"
                            >Needs a default amount. Without one, the counselor
                            is asked to raise it by hand.</span
                        >
                    </span>
                </label>
                <label class="flex items-center gap-2.5 text-[13px]">
                    <Checkbox
                        :model-value="form.is_active"
                        @update:model-value="
                            (v) => (form.is_active = v === true)
                        "
                    />
                    Active
                </label>
                <div class="flex justify-end gap-2">
                    <Button
                        v-if="editing"
                        type="button"
                        variant="outline"
                        @click="cancelEdit"
                        >Cancel</Button
                    >
                    <Button
                        type="submit"
                        :disabled="form.processing || !form.name.trim()"
                    >
                        {{ editing ? 'Save changes' : 'Add type' }}
                    </Button>
                </div>
            </form>
        </PanelCard>
    </div>

    <ConfirmDialog
        :open="deleting !== null"
        :title="`Delete ${deleting?.name}?`"
        description="Only types that no invoice uses can be deleted."
        confirm-label="Delete"
        destructive
        @update:open="(v) => !v && (deleting = null)"
        @confirm="remove"
    />
</template>
