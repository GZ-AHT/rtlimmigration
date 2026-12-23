<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import ImageField from '@/components/cms/ImageField.vue';
import RichTextEditor from '@/components/cms/RichTextEditor.vue';
import SeoPanel from '@/components/cms/SeoPanel.vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import FormField from '@/components/panel/FormField.vue';
import PageHeader from '@/components/panel/PageHeader.vue';
import PanelCard from '@/components/panel/PanelCard.vue';
import SelectInput from '@/components/panel/SelectInput.vue';
import TextArea from '@/components/panel/TextArea.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { index, store, update } from '@/routes/admin/cms/pathway-posts';
import type { MediaItem, Option, SeoValue } from '@/types';

type PostData = {
    id: number;
    title: string;
    slug: string;
    category: string;
    country_id: string;
    level: string;
    summary: string;
    content: string;
    image: MediaItem | null;
    is_active: boolean;
    is_featured: boolean;
    seo: SeoValue;
};

const props = defineProps<{
    post: PostData | null;
    categories: Option[];
    countries: Option[];
    levels: Option[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Pathway articles', href: index() },
            { title: 'Edit', href: '#' },
        ],
    },
});

const emptySeo: SeoValue = {
    meta_title: '',
    meta_description: '',
    meta_keywords: '',
    focus_keyword: '',
    canonical_url: '',
    og_title: '',
    og_description: '',
    og_image: null,
    twitter_card: '',
    custom_schema: '',
    seo_enabled: true,
    noindex: false,
    nofollow: false,
};

const form = useForm({
    title: props.post?.title ?? '',
    slug: props.post?.slug ?? '',
    category: props.post?.category ?? 'student-visa',
    country_id: props.post?.country_id ?? '',
    level: props.post?.level ?? '',
    summary: props.post?.summary ?? '',
    content: props.post?.content ?? '',
    image: props.post?.image ?? (null as MediaItem | null),
    is_active: props.post?.is_active ?? true,
    is_featured: props.post?.is_featured ?? false,
    seo: props.post?.seo ? { ...emptySeo, ...props.post.seo } : { ...emptySeo },
});

function save(): void {
    const payload = form.transform((d) => ({
        ...d,
        image: undefined,
        image_id: d.image?.id ?? null,
        country_id: d.country_id || null,
        level: d.level || null,
        seo: {
            ...d.seo,
            og_image: undefined,
            og_image_id: d.seo.og_image?.id ?? null,
        },
    }));

    if (props.post) {
        payload.put(update(props.post.id).url);
    } else {
        payload.post(store().url);
    }
}
</script>

<template>
    <Head :title="post ? `Edit: ${post.title}` : 'New pathway article'" />

    <PageHeader
        eyebrow="Website CMS"
        :title="post ? post.title : 'New pathway article'"
        description="Shown on the Pathways page and in the homepage finder."
    >
        <template #actions>
            <Button variant="outline" as-child>
                <Link :href="index().url"
                    ><AppIcon name="arrow_back" :size="18" /> Back to
                    articles</Link
                >
            </Button>
            <Button v-if="post" variant="outline" as-child>
                <a
                    :href="`/pathways/${post.slug}`"
                    target="_blank"
                    rel="noopener"
                    ><AppIcon name="open_in_new" :size="18" /> View page</a
                >
            </Button>
        </template>
    </PageHeader>

    <form
        class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]"
        @submit.prevent="save"
    >
        <div class="flex flex-col gap-6">
            <PanelCard title="Article content">
                <div class="flex flex-col gap-4">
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

                    <FormField
                        v-slot="{ id, invalid }"
                        label="URL slug"
                        hint="Leave blank to generate from title."
                        :error="form.errors.slug"
                    >
                        <Input
                            :id="id"
                            v-model="form.slug"
                            maxlength="220"
                            placeholder="e.g. how-the-student-visa-process-works"
                            :aria-invalid="invalid"
                        />
                    </FormField>

                    <FormField
                        v-slot="{ id, describedBy }"
                        label="Summary"
                        hint="Shown on cards and below the heading."
                        :error="form.errors.summary"
                    >
                        <TextArea
                            :id="id"
                            v-model="form.summary"
                            :rows="3"
                            :maxlength="300"
                            :described-by="describedBy"
                        />
                    </FormField>

                    <FormField
                        label="Article body"
                        :error="form.errors.content"
                    >
                        <RichTextEditor v-model="form.content" />
                    </FormField>
                </div>
            </PanelCard>

            <SeoPanel
                v-model="form.seo"
                :errors="form.errors as Record<string, string>"
                :fallback-title="form.title"
                :fallback-description="form.summary"
                :path="`/pathways/${form.slug || '…'}`"
            />
        </div>

        <div class="flex flex-col gap-4">
            <PanelCard title="Publish">
                <div class="flex flex-col gap-4">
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
                            :options="[
                                { value: '', label: 'Any destination' },
                                ...countries,
                            ]"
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
                            :options="[
                                { value: '', label: 'Any level' },
                                ...levels,
                            ]"
                        />
                    </FormField>

                    <label class="flex items-center gap-2 text-[13px]">
                        <Checkbox
                            :model-value="form.is_active"
                            @update:model-value="
                                (v) => (form.is_active = v === true)
                            "
                        />
                        Shown on website
                    </label>

                    <label class="flex items-center gap-2 text-[13px]">
                        <Checkbox
                            :model-value="form.is_featured"
                            @update:model-value="
                                (v) => (form.is_featured = v === true)
                            "
                        />
                        Featured
                    </label>

                    <div class="flex gap-2 pt-2">
                        <Button
                            type="submit"
                            class="flex-1"
                            :disabled="form.processing"
                            >{{
                                post ? 'Save changes' : 'Create article'
                            }}</Button
                        >
                        <Button type="button" variant="outline" as-child>
                            <Link :href="index().url">Cancel</Link>
                        </Button>
                    </div>
                </div>
            </PanelCard>

            <PanelCard title="Featured image">
                <ImageField
                    v-model="form.image"
                    label="Photo"
                    :error="(form.errors as Record<string, string>).image_id"
                />
            </PanelCard>
        </div>
    </form>
</template>
