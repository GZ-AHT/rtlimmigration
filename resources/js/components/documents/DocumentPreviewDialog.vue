<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';

/**
 * Shows a document (PDF or image) in a popup instead of a new tab. The file
 * is fetched with the user's session and shown from a local blob, so the
 * server's strict no-script headers stay as they are. Anything the browser
 * can't preview offers the download instead.
 */
const props = defineProps<{ url: string | null; name: string }>();
const open = defineModel<boolean>('open', { default: false });

const loading = ref(false);
const failed = ref(false);
const blobUrl = ref<string | null>(null);
const kind = ref<'pdf' | 'image' | 'other'>('other');

const downloadUrl = computed(() =>
    props.url
        ? props.url + (props.url.includes('?') ? '&' : '?') + 'download=1'
        : null,
);

function release(): void {
    if (blobUrl.value) {
        URL.revokeObjectURL(blobUrl.value);
        blobUrl.value = null;
    }
}

async function load(url: string): Promise<void> {
    release();
    loading.value = true;
    failed.value = false;
    kind.value = 'other';

    try {
        const res = await fetch(url, {
            credentials: 'same-origin',
            headers: { Accept: '*/*' },
        });

        if (!res.ok) {
            throw new Error(String(res.status));
        }

        const type = (res.headers.get('Content-Type') ?? '').split(';')[0];
        const disposition = res.headers.get('Content-Disposition') ?? '';

        if (disposition.startsWith('attachment')) {
            return;
        }

        const blob = await res.blob();

        if (type === 'application/pdf') {
            kind.value = 'pdf';
        } else if (type.startsWith('image/')) {
            kind.value = 'image';
        } else {
            return;
        }

        blobUrl.value = URL.createObjectURL(new Blob([blob], { type }));
    } catch {
        failed.value = true;
    } finally {
        loading.value = false;
    }
}

watch(
    () => [open.value, props.url] as const,
    ([isOpen, url]) => {
        if (isOpen && url) {
            void load(url);
        } else if (!isOpen) {
            release();
        }
    },
);

onBeforeUnmount(release);
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="flex h-[88dvh] max-h-[900px] w-[calc(100vw-1.5rem)] flex-col gap-3 sm:max-w-4xl"
        >
            <DialogHeader class="pr-8">
                <DialogTitle class="truncate">{{ name }}</DialogTitle>
                <DialogDescription class="sr-only">
                    Document preview
                </DialogDescription>
            </DialogHeader>

            <div
                class="relative flex min-h-0 flex-1 items-center justify-center overflow-auto rounded-lg border bg-muted/40"
            >
                <Spinner v-if="loading" class="size-6" />
                <iframe
                    v-else-if="kind === 'pdf' && blobUrl"
                    :src="blobUrl"
                    :title="name"
                    class="size-full"
                />
                <img
                    v-else-if="kind === 'image' && blobUrl"
                    :src="blobUrl"
                    :alt="name"
                    class="max-h-full max-w-full object-contain"
                />
                <p
                    v-else
                    class="max-w-xs p-6 text-center text-sm text-muted-foreground"
                >
                    {{
                        failed
                            ? 'This document could not be loaded.'
                            : 'This file type can’t be previewed here. Download it to open it.'
                    }}
                </p>
            </div>

            <div class="flex justify-end">
                <Button v-if="downloadUrl" as-child variant="outline">
                    <a :href="downloadUrl" :download="name">
                        <AppIcon name="download" :size="18" /> Download
                    </a>
                </Button>
            </div>
        </DialogContent>
    </Dialog>
</template>
