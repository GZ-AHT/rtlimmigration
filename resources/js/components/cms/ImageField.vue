<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import MediaPicker from '@/components/cms/MediaPicker.vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useMediaLibrary } from '@/composables/useMediaLibrary';
import type { MediaItem } from '@/types';

/** One image (or video) chosen from the media library (stored as its id). */
const props = withDefaults(
    defineProps<{ label: string; hint?: string; kind?: 'image' | 'video' }>(),
    { kind: 'image' },
);
const model = defineModel<MediaItem | null>({ default: null });
const picking = ref(false);

const { updateMeta } = useMediaLibrary();
const draftName = ref('');
const draftAlt = ref('');
const savingMeta = ref(false);
const savedMeta = ref(false);
const metaError = ref<string | null>(null);

watch(
    () => model.value,
    (item) => {
        draftName.value = item?.name ?? '';
        draftAlt.value = item?.alt ?? '';
        savedMeta.value = false;
        metaError.value = null;
    },
    { immediate: true },
);

const isDirty = computed(() => {
    if (!model.value) {
        return false;
    }

    return (
        draftName.value.trim() !== (model.value.name ?? '') ||
        (props.kind === 'image' &&
            draftAlt.value.trim() !== (model.value.alt ?? ''))
    );
});

async function saveMeta(): Promise<void> {
    if (!model.value || savingMeta.value || !isDirty.value) {
        return;
    }

    savingMeta.value = true;
    savedMeta.value = false;
    metaError.value = null;

    try {
        const updated = await updateMeta(model.value.id, {
            name: draftName.value.trim(),
            ...(props.kind === 'image' ? { alt: draftAlt.value.trim() } : {}),
        });
        model.value = updated;
        savedMeta.value = true;
    } catch (e) {
        metaError.value = (e as Error).message;
    } finally {
        savingMeta.value = false;
    }
}
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <span class="text-[13px] font-semibold text-foreground">{{
            label
        }}</span>
        <div class="flex items-center gap-3">
            <button
                type="button"
                class="grid size-20 shrink-0 place-items-center overflow-hidden rounded-md border border-dashed border-border bg-muted/40 hover:bg-muted"
                :aria-label="model ? `Change ${label}` : `Choose ${label}`"
                @click="picking = true"
            >
                <video
                    v-if="model && kind === 'video'"
                    :src="model.url"
                    class="size-full object-cover"
                    muted
                    preload="metadata"
                />

                <img
                    v-else-if="model"
                    :src="model.url"
                    :alt="model.alt ?? ''"
                    class="size-full object-cover"
                />

                <AppIcon
                    v-else
                    :name="
                        kind === 'video' ? 'video_call' : 'add_photo_alternate'
                    "
                    :size="24"
                />
            </button>
            <div class="flex flex-col items-start gap-1 text-[12px]">
                <button
                    type="button"
                    class="font-semibold text-primary hover:underline"
                    @click="picking = true"
                >
                    {{
                        model
                            ? 'Change'
                            : kind === 'video'
                              ? 'Choose video'
                              : 'Choose image'
                    }}
                </button>
                <button
                    v-if="model"
                    type="button"
                    class="text-muted-foreground hover:text-danger"
                    @click="model = null"
                >
                    Remove
                </button>
                <span v-if="hint" class="text-muted-foreground">{{
                    hint
                }}</span>
            </div>
        </div>

        <div
            v-if="model"
            class="mt-1 flex flex-col gap-2 rounded-md border border-border bg-muted/20 p-2.5"
        >
            <div class="flex flex-col gap-1">
                <label class="text-[11px] font-medium text-muted-foreground"
                    >File name</label
                >
                <Input
                    v-model="draftName"
                    maxlength="200"
                    class="h-8 text-[12px]"
                    placeholder="Image file name"
                />
            </div>
            <div v-if="kind === 'image'" class="flex flex-col gap-1">
                <label class="text-[11px] font-medium text-muted-foreground"
                    >Image ALT text (SEO)</label
                >
                <Input
                    v-model="draftAlt"
                    maxlength="255"
                    class="h-8 text-[12px]"
                    placeholder="Describe this image for SEO & accessibility"
                />
            </div>
            <div class="flex items-center justify-between gap-2 pt-0.5">
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    class="h-7 px-2.5 text-[11px]"
                    :disabled="savingMeta || !isDirty"
                    @click="saveMeta"
                >
                    {{ savingMeta ? 'Saving…' : 'Save image details' }}
                </Button>
                <span
                    v-if="savedMeta"
                    class="text-[11px] font-medium text-success"
                    >Saved</span
                >
                <span v-else-if="metaError" class="text-[11px] text-danger">{{
                    metaError
                }}</span>
            </div>
        </div>

        <MediaPicker
            v-model:open="picking"
            :kind="kind"
            @select="(items) => (model = items[0] ?? null)"
        />
    </div>
</template>
