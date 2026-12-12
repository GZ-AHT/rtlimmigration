<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import ImageField from '@/components/cms/ImageField.vue';
import RichTextEditor from '@/components/cms/RichTextEditor.vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import ConfirmDialog from '@/components/panel/ConfirmDialog.vue';
import FormField from '@/components/panel/FormField.vue';
import PageHeader from '@/components/panel/PageHeader.vue';
import PanelCard from '@/components/panel/PanelCard.vue';
import SelectInput from '@/components/panel/SelectInput.vue';
import StatusBadge from '@/components/panel/StatusBadge.vue';
import TextArea from '@/components/panel/TextArea.vue';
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
import {
    destroy,
    index,
    store,
    update,
} from '@/routes/admin/cms/pathway-posts';
import type { MediaItem, Option } from '@/types';

type P = {
    id: number;
    title: string;
    slug: string;
    category: string;
    category_label: string;
    country_id: string;
    country: string | null;
    level: string;
    summary: string;
    content: string;
    image: MediaItem | null;
    is_active: boolean;
    is_featured: boolean;
    url: string;
};

defineProps<{
    posts: P[];
    categories: Option[];
    countries: Option[];
    levels: Option[];
}>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'Pathway articles', href: index() }] },
});

const editing = ref<P | null>(null);
const open = ref(false);
const form = useForm({
    title: '',
    category: 'student-visa',
    country_id: '',
    level: '',
    summary: '',
    content: '',
    image: null as MediaItem | null,
    is_active: true,
    is_featured: false,
});

function openNew(): void {
    editing.value = null;
    form.reset();
    form.clearErrors();
    open.value = true;
}

function openEdit(p: P): void {
    editing.value = p;
    Object.assign(form, {
        title: p.title,
        category: p.category,
        country_id: p.country_id,
        level: p.level,
        summary: p.summary,
        content: p.content,
        image: p.image,
        is_active: p.is_active,
        is_featured: p.is_featured,
    });
    form.clearErrors();
    open.value = true;
}

function save(): void {
    const payload = form.transform((d) => ({
        ...d,
        image: undefined,
        image_id: d.image?.id ?? null,
        country_id: d.country_id || null,
        level: d.level || null,
    }));
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            form.reset();
        },
    };

    if (editing.value) {
        payload.put(update(editing.value.id).url, options);
    } else {
        payload.post(store().url, options);
    }
}

const deleting = ref<P | null>(null);
</script>

<template>
    <Head title="Pathway articles" />

    <PageHeader
        eyebrow="Website CMS"
        title="Pathway articles"
        description="Shown on the Pathways page, where the homepage finder sends people. Each article opens its own page. Leave destination and level empty to show it for everyone."
    >
        <template #actions>
            <Button @click="openNew"
                ><AppIcon name="add" :size="18" /> Add article</Button
            >
        </template>
    </PageHeader>

    <PanelCard>
        <p
            v-if="posts.length === 0"
            class="py-6 text-center text-[13px] text-muted-foreground"
        >
            No pathway articles yet. The Pathways page shows an empty message
            until you add some.
        </p>
        <ul class="divide-y divide-border">
            <li
                v-for="p in posts"
                :key="p.id"
                class="flex items-start gap-3 py-3"
            >
                <img
                    v-if="p.image"
                    :src="p.image.url"
                    alt=""
                    class="size-12 shrink-0 rounded-lg object-cover"
                />
                <div class="min-w-0 flex-1">
                    <p
                        class="text-[13px] font-semibold"
                        :class="
                            p.is_active
                                ? ''
                                : 'text-muted-foreground line-through'
                        "
                    >
                        {{ p.title }}
                    </p>
                    <p class="line-clamp-1 text-[12px] text-muted-foreground">
                        {{ p.summary }}
                    </p>
                    <div class="mt-1 flex flex-wrap gap-1">
                        <StatusBadge :label="p.category_label" tone="neutral" />
                        <StatusBadge
                            v-if="p.country"
                            :label="p.country"
                            tone="neutral"
                        />
                        <StatusBadge
                            v-if="p.is_featured"
                            label="Featured"
                            tone="warning"
                        />
                        <StatusBadge
                            v-if="!p.is_active"
                            label="Hidden"
                            tone="neutral"
                        />
                    </div>
                </div>
                <a
                    :href="p.url"
                    target="_blank"
                    rel="noopener"
                    class="tiny-action"
                    >View</a
                >
                <button type="button" class="tiny-action" @click="openEdit(p)">
                    Edit
                </button>
                <button type="button" class="tiny-action" @click="deleting = p">
                    Delete
                </button>
            </li>
        </ul>
    </PanelCard>

    <Dialog v-model:open="open">
        <DialogContent
            class="max-h-[90vh] overflow-y-auto rounded-[14px] sm:max-w-[720px]"
        >
            <DialogHeader
                ><DialogTitle class="font-display text-xl font-extrabold">{{
                    editing ? 'Edit pathway article' : 'Add pathway article'
                }}</DialogTitle></DialogHeader
            >
            <form class="flex flex-col gap-3.5" @submit.prevent="save">
                <FormField
                    v-slot="{ id, invalid }"
                    label="Title"
                    required
                    :error="form.errors.title"
                >
                    <Input
                        :id="id"
                        v-model="form.title"
                        maxlength="200"
                        :aria-invalid="invalid"
                    />
                </FormField>
                <div class="grid gap-3 sm:grid-cols-3">
                    <FormField
                        v-slot="{ id }"
                        label="Category"
                        required
                        :error="form.errors.category"
                    >
                        <SelectInput
                            :id="id"
                            v-model="form.category"
                            :options="categories"
                        />
                    </FormField>
                    <FormField
                        v-slot="{ id }"
                        label="Destination"
                        :error="form.errors.country_id"
                    >
                        <SelectInput
                            :id="id"
                            v-model="form.country_id"
                            :options="countries"
                            placeholder="Everyone"
                        />
                    </FormField>
                    <FormField
                        v-slot="{ id }"
                        label="Study level"
                        :error="form.errors.level"
                    >
                        <SelectInput
                            :id="id"
                            v-model="form.level"
                            :options="levels"
                            placeholder="Everyone"
                        />
                    </FormField>
                </div>
                <FormField
                    v-slot="{ id, invalid }"
                    label="Short summary"
                    :error="form.errors.summary"
                >
                    <TextArea
                        :id="id"
                        v-model="form.summary"
                        :rows="2"
                        :maxlength="300"
                        :invalid="invalid"
                    />
                </FormField>
                <FormField
                    v-slot="{ id, invalid }"
                    label="Article"
                    :error="form.errors.content"
                >
                    <RichTextEditor
                        :id="id"
                        v-model="form.content"
                        :invalid="invalid"
                        min-height="260px"
                    />
                </FormField>
                <ImageField
                    v-model="form.image"
                    label="Photo"
                    hint="Shown on the card and at the top of the article."
                />
                <div class="flex flex-wrap gap-4">
                    <label class="flex items-center gap-2 text-[13px]"
                        ><Checkbox
                            :model-value="form.is_active"
                            @update:model-value="
                                (v) => (form.is_active = v === true)
                            "
                        />
                        Shown on the website</label
                    >
                    <label class="flex items-center gap-2 text-[13px]"
                        ><Checkbox
                            :model-value="form.is_featured"
                            @update:model-value="
                                (v) => (form.is_featured = v === true)
                            "
                        />
                        Featured (listed first)</label
                    >
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                        >Cancel</Button
                    >
                    <Button type="submit" :disabled="form.processing"
                        >Save</Button
                    >
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <ConfirmDialog
        :open="deleting !== null"
        :title="`Delete “${deleting?.title}”?`"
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
