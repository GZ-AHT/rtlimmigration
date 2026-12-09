<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import PanelCard from '@/components/panel/PanelCard.vue';
import SignatureCropper from '@/components/settings/SignatureCropper.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { destroy, store, update } from '@/routes/signature';

/**
 * Upload, switch on/off and remove the signature printed on money receipts.
 * The same picture prints on every copy (applicant, file, office).
 */
defineProps<{
    signature: {
        allowed: boolean;
        has: boolean;
        enabled: boolean;
        url: string | null;
    };
    /** Which signature line it fills, for the helper text. */
    line: 'applicant' | 'accounts';
}>();

const input = ref<HTMLInputElement | null>(null);
const busy = ref(false);
const removeBackground = ref(true);
const cropping = ref<File | null>(null);

function pick(e: Event): void {
    cropping.value = (e.target as HTMLInputElement).files?.[0] ?? null;

    // Allow choosing the same file again after cancelling.
    if (input.value) {
        input.value.value = '';
    }
}

function upload(file: File): void {
    cropping.value = null;
    busy.value = true;
    router.post(
        store().url,
        { signature: file, remove_background: removeBackground.value },
        {
            forceFormData: true,
            preserveScroll: true,
            onError: (errors) =>
                toast.error(
                    Object.values(errors)[0] ??
                        'Could not upload the signature.',
                ),
            onFinish: () => (busy.value = false),
        },
    );
}

function toggle(enabled: boolean): void {
    router.patch(update().url, { enabled }, { preserveScroll: true });
}

function remove(): void {
    router.delete(destroy().url, { preserveScroll: true });
}
</script>

<template>
    <PanelCard
        v-if="signature.allowed"
        title="Signature"
        :description="
            line === 'applicant'
                ? 'Printed above “Applicant / Guardian’s Signature” on your money receipts.'
                : 'Printed above “Asst. Manager / Manager (Accounts)” on the receipts you confirm.'
        "
    >
        <SignatureCropper
            v-if="cropping"
            :file="cropping"
            :busy="busy"
            @crop="upload"
            @cancel="cropping = null"
        />
        <div v-else class="flex flex-col gap-4">
            <div
                class="flex h-28 w-full max-w-sm shrink-0 items-center justify-center overflow-hidden rounded-lg border border-dashed bg-white p-2"
            >
                <img
                    v-if="signature.url"
                    :src="signature.url"
                    alt="Your signature"
                    class="max-h-24 max-w-full object-contain"
                />
                <span v-else class="text-xs text-muted-foreground"
                    >No signature uploaded yet</span
                >
            </div>

            <label
                v-if="signature.has"
                class="flex items-center gap-2 text-[13px]"
            >
                <Checkbox
                    :model-value="signature.enabled"
                    @update:model-value="(v) => toggle(v === true)"
                />
                Print this signature on receipts
            </label>

            <label class="flex items-center gap-2 text-[13px]">
                <Checkbox
                    :model-value="removeBackground"
                    @update:model-value="(v) => (removeBackground = v === true)"
                />
                Remove the background when I upload (keeps only the ink)
            </label>

            <div class="flex flex-wrap items-center gap-2">
                <input
                    ref="input"
                    type="file"
                    accept="image/png,image/jpeg"
                    class="sr-only"
                    aria-label="Upload signature"
                    @change="pick"
                />
                <Button
                    type="button"
                    variant="outline"
                    :disabled="busy"
                    @click="input?.click()"
                >
                    {{
                        signature.has ? 'Replace signature' : 'Upload signature'
                    }}
                </Button>
                <Button
                    v-if="signature.has"
                    type="button"
                    variant="ghost"
                    class="text-danger"
                    @click="remove"
                >
                    Remove
                </Button>
                <span class="text-[11px] text-muted-foreground"
                    >PNG or JPG, up to 1 MB. A dark signature on a white or
                    transparent background looks best.</span
                >
            </div>
        </div>
    </PanelCard>
</template>
