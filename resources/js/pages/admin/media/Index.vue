<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import AppIcon from '@/components/panel/AppIcon.vue';
import ConfirmDialog from '@/components/panel/ConfirmDialog.vue';
import EmptyState from '@/components/panel/EmptyState.vue';
import PageHeader from '@/components/panel/PageHeader.vue';
import PanelCard from '@/components/panel/PanelCard.vue';
import SearchInput from '@/components/panel/SearchInput.vue';
import TablePagination from '@/components/panel/TablePagination.vue';
import UploadProgress from '@/components/panel/UploadProgress.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { useFileDrop } from '@/composables/useFileDrop';
import { useFilters } from '@/composables/useFilters';
import { useMediaLibrary } from '@/composables/useMediaLibrary';
import { copyText } from '@/lib/copyText';
import { destroy, index, update } from '@/routes/admin/media';
import type { MediaItem, Paginated } from '@/types';

const props = defineProps<{
    media: Paginated<MediaItem>;
    filters: { search: string; missing_alt: string };
    limits: {
        max_mb: number;
        extensions: string[];
        video_max_mb: number;
        video_extensions: string[];
        pdf_max_mb: number;
    };
    canManage: boolean;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Media library', href: index() }] },
});

const { filters } = useFilters(
    { ...props.filters },
    { only: ['media', 'filters'] },
);
const { upload } = useMediaLibrary();
const uploading = ref(false);
const progress = ref({ name: '', percent: 0, current: 0, total: 0 });
const selected = ref<MediaItem | null>(null);
const name = ref('');
const alt = ref('');
const renameFile = ref(false);
const saving = ref(false);
const deleting = ref(false);

async function uploadAll(files: File[]): Promise<void> {
    if (!props.canManage || uploading.value || files.length === 0) return;
    uploading.value = true;

    for (const [i, file] of files.entries()) {
        progress.value = {
            name: file.name,
            percent: 0,
            current: i + 1,
            total: files.length,
        };

        try {
            await upload(file, (percent) => (progress.value.percent = percent));
        } catch (e) {
            toast.error(`${file.name}: ${(e as Error).message}`);
        }
    }

    uploading.value = false;
    router.reload({ only: ['media'] });
}

function onUpload(event: Event): void {
    const input = event.target as HTMLInputElement;
    const files = Array.from(input.files ?? []);
    input.value = '';
    void uploadAll(files);
}

const { dragging, handlers } = useFileDrop((files) => void uploadAll(files));

// The full address, so it can be pasted anywhere.
const link = computed(() =>
    selected.value
        ? new URL(selected.value.url, window.location.origin).href
        : '',
);

async function copyLink(): Promise<void> {
    if (await copyText(link.value)) {
        toast.success('Link copied.');
    } else {
        toast.error('Could not copy. Select the link and copy it.');
    }
}

function pick(item: MediaItem): void {
    selected.value = item;
    name.value = item.name;
    alt.value = item.alt ?? '';
    renameFile.value = false;
}

function saveDetails(): void {
    if (!selected.value || saving.value) return;
    const targetId = selected.value.id;
    saving.value = true;
    router.patch(
        update(targetId).url,
        {
            name: name.value,
            alt: alt.value,
            rename_file: renameFile.value,
        },
        {
            preserveScroll: true,
            only: ['media'],
            onSuccess: () => {
                const updated = props.media.data.find((m) => m.id === targetId);
                if (updated) {
                    selected.value = updated;
                    name.value = updated.name;
                    alt.value = updated.alt ?? '';
                }
                renameFile.value = false;
                toast.success('File details saved.');
            },
            onError: (errors) => {
                toast.error(
                    errors.name ?? errors.alt ?? 'Could not save changes.',
                );
            },
            onFinish: () => {
                saving.value = false;
            },
        },
    );
}

function remove(): void {
    if (!selected.value) return;
    router.delete(destroy(selected.value.id).url, {
        data: selected.value.used_in?.length ? { force: true } : {},
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            selected.value = null;
        },
    });
}

const kb = (b: number) =>
    b > 1048576
        ? `${(b / 1048576).toFixed(1)} MB`
        : `${Math.round(b / 1024)} KB`;
</script>

<template>
    <Head title="Media library" />

    <PageHeader
        eyebrow="Website"
        title="Media library"
        description="Images, videos and PDF files for the website."
    >
        <template v-if="canManage" #actions>
            <label
                class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-md bg-primary px-3 text-[13px] font-semibold text-primary-foreground hover:bg-primary/90"
                :class="uploading ? 'pointer-events-none opacity-60' : ''"
            >
                <AppIcon name="upload" :size="18" />
                {{ uploading ? 'Uploading…' : 'Upload' }}
                <input
                    type="file"
                    class="sr-only"
                    multiple
                    :accept="
                        [
                            ...limits.extensions,
                            ...limits.video_extensions,
                            'pdf',
                        ]
                            .map((e) => `.${e}`)
                            .join(',')
                    "
                    @change="onUpload"
                />
            </label>
        </template>
    </PageHeader>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_300px]">
        <PanelCard
            :class="dragging && canManage ? 'ring-2 ring-primary' : ''"
            v-on="handlers"
        >
            <p
                v-if="canManage"
                class="mb-3 flex items-center justify-center gap-2 rounded-md border-2 border-dashed px-3 py-5 text-center text-[13px]"
                :class="
                    dragging
                        ? 'border-primary bg-muted text-primary'
                        : 'border-border text-muted-foreground'
                "
            >
                <AppIcon name="upload_file" :size="20" />
                {{
                    uploading
                        ? 'Uploading…'
                        : dragging
                          ? 'Drop the files to upload them'
                          : 'Drag and drop images, videos or PDF files here'
                }}
            </p>
            <UploadProgress v-if="uploading" v-bind="progress" class="mb-3" />
            <div class="mb-3 flex flex-wrap items-center gap-3">
                <div class="max-w-sm min-w-60 flex-1">
                    <SearchInput
                        v-model="filters.search"
                        placeholder="Search by name or description…"
                    />
                </div>
                <label class="flex items-center gap-2 text-[13px]">
                    <Checkbox
                        :model-value="filters.missing_alt === '1'"
                        @update:model-value="
                            (v) => (filters.missing_alt = v === true ? '1' : '')
                        "
                    />
                    Missing alt text
                </label>
            </div>
            <EmptyState
                v-if="media.data.length === 0"
                icon="perm_media"
                title="No files yet"
                :description="`Images: ${limits.extensions.join(', ').toUpperCase()}, up to ${limits.max_mb} MB. Videos: ${limits.video_extensions.join(', ').toUpperCase()}, up to ${limits.video_max_mb} MB. PDF, up to ${limits.pdf_max_mb} MB.`"
            />
            <ul class="grid grid-cols-3 gap-2 sm:grid-cols-4 xl:grid-cols-6">
                <li v-for="item in media.data" :key="item.id">
                    <button
                        type="button"
                        class="block aspect-square w-full overflow-hidden rounded-md border-2 bg-muted"
                        :class="
                            selected?.id === item.id
                                ? 'border-primary'
                                : 'border-transparent hover:border-border'
                        "
                        :title="item.name"
                        @click="pick(item)"
                    >
                        <video
                            v-if="item.kind === 'video'"
                            :src="item.url"
                            class="size-full object-cover"
                            muted
                            preload="metadata"
                        />

                        <span
                            v-else-if="item.kind === 'document'"
                            class="flex size-full flex-col items-center justify-center gap-1 p-2"
                        >
                            <AppIcon
                                name="picture_as_pdf"
                                :size="34"
                                class="text-danger"
                            />
                            <span
                                class="line-clamp-2 text-[11px] break-all text-muted-foreground"
                                >{{ item.name }}</span
                            >
                        </span>

                        <img
                            v-else
                            :src="item.url"
                            :alt="item.alt ?? item.name"
                            class="size-full object-cover"
                            loading="lazy"
                        />
                    </button>
                </li>
            </ul>
            <TablePagination v-if="media.last_page > 1" :meta="media" />
        </PanelCard>

        <PanelCard title="Details" class="self-start">
            <p v-if="!selected" class="text-[13px] text-muted-foreground">
                Choose a file to see its details.
            </p>
            <div v-else class="flex flex-col gap-3 text-[13px]">
                <video
                    v-if="selected.kind === 'video'"
                    :src="selected.url"
                    class="w-full rounded-md border border-border"
                    controls
                    muted
                    preload="metadata"
                />

                <span
                    v-else-if="selected.kind === 'document'"
                    class="grid place-items-center rounded-md border border-border bg-muted py-8"
                >
                    <AppIcon
                        name="picture_as_pdf"
                        :size="48"
                        class="text-danger"
                    />
                </span>

                <img
                    v-else
                    :src="selected.url"
                    :alt="selected.alt ?? ''"
                    class="w-full rounded-md border border-border"
                />
                <p class="font-semibold break-all">{{ selected.name }}</p>
                <p class="text-muted-foreground">
                    <template v-if="selected.width"
                        >{{ selected.width }} × {{ selected.height }} px ·
                    </template>
                    <template v-else-if="selected.kind === 'video'"
                        >Video ·
                    </template>
                    <template v-else-if="selected.kind === 'document'"
                        >PDF ·
                    </template>
                    {{ kb(selected.size) }}
                </p>
                <div class="flex flex-col gap-1.5">
                    <span class="font-semibold">File link</span>
                    <div class="flex gap-1.5">
                        <Input
                            :model-value="link"
                            readonly
                            aria-label="File link"
                            @focus="
                                ($event.target as HTMLInputElement).select()
                            "
                        />
                        <button
                            type="button"
                            class="tiny-action shrink-0"
                            @click="copyLink"
                        >
                            <AppIcon name="content_copy" :size="14" /> Copy
                        </button>
                    </div>
                </div>
                <a
                    :href="selected.url"
                    target="_blank"
                    rel="noopener"
                    class="font-semibold text-primary hover:underline"
                    >{{
                        selected.kind === 'document'
                            ? 'Open the PDF'
                            : 'Open full size'
                    }}</a
                >
                <div>
                    <p class="font-semibold">Used in</p>
                    <ul
                        v-if="selected.used_in?.length"
                        class="mt-1 list-disc pl-4 text-muted-foreground"
                    >
                        <li v-for="place in selected.used_in" :key="place">
                            {{ place }}
                        </li>
                    </ul>
                    <p v-else class="text-muted-foreground">
                        Not used anywhere yet.
                    </p>
                </div>
                <template v-if="canManage">
                    <label class="flex flex-col gap-1.5">
                        <span class="font-semibold">File name</span>
                        <Input
                            v-model="name"
                            maxlength="180"
                            placeholder="e.g. study-guide.pdf"
                        />
                    </label>
                    <label
                        class="flex items-start gap-2 text-[12px] text-muted-foreground"
                    >
                        <Checkbox
                            :model-value="renameFile"
                            class="mt-0.5"
                            @update:model-value="
                                (v) => (renameFile = v === true)
                            "
                        />
                        <span>
                            Update file link URL too
                            <span class="block text-[11px] opacity-80">
                                Changes the File link to match the new name.
                                Leave unchecked if the old link is already used
                                elsewhere.
                            </span>
                        </span>
                    </label>
                    <label class="flex flex-col gap-1.5">
                        <span class="font-semibold">{{
                            selected.kind === 'document'
                                ? 'Description'
                                : 'Description (alt text)'
                        }}</span>
                        <Input
                            v-model="alt"
                            maxlength="255"
                            :placeholder="
                                selected.kind === 'document'
                                    ? 'What the file is'
                                    : 'What the image shows'
                            "
                        />
                    </label>
                    <div class="flex justify-between">
                        <button
                            type="button"
                            class="tiny-action disabled:opacity-50"
                            :disabled="saving"
                            @click="saveDetails"
                        >
                            {{ saving ? 'Saving…' : 'Save changes' }}
                        </button>
                        <button
                            type="button"
                            class="tiny-action text-danger"
                            @click="deleting = true"
                        >
                            Delete
                        </button>
                    </div>
                </template>
            </div>
        </PanelCard>
    </div>

    <ConfirmDialog
        v-model:open="deleting"
        :title="
            selected?.used_in?.length
                ? 'Delete a file that is in use?'
                : 'Delete this file?'
        "
        :description="
            selected?.used_in?.length
                ? `It is used in ${selected.used_in.length} place${selected.used_in.length === 1 ? '' : 's'} (${selected.used_in.slice(0, 3).join(', ')}${selected.used_in.length > 3 ? ', …' : ''}). Those will show no image.`
                : selected?.kind === 'document'
                  ? 'Any place where you pasted its link will stop working.'
                  : 'Nothing uses it, so no page will change.'
        "
        :confirm-label="selected?.used_in?.length ? 'Delete anyway' : 'Delete'"
        destructive
        @confirm="remove"
    />
</template>
