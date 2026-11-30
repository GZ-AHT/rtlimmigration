<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import SignatureRichText from '@/components/email/SignatureRichText.vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import ConfirmDialog from '@/components/panel/ConfirmDialog.vue';
import FormField from '@/components/panel/FormField.vue';
import PanelCard from '@/components/panel/PanelCard.vue';
import PanelTabs from '@/components/panel/PanelTabs.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { headers } from '@/composables/useMessageThread';
import { clone } from '@/lib/clone';

type Fields = {
    name: string;
    job_title: string;
    company: string;
    phones: string;
    email: string;
    website: string;
    locations: { label: string; address: string }[];
    photo: string | null;
};

const props = defineProps<{
    signature: {
        format: 'text' | 'rich' | 'template' | null;
        body: string;
        design: { template: string; fields: Partial<Fields> } | null;
        html: string;
    };
    options: {
        templates: { key: string; label: string; photo: boolean }[];
        defaults: Fields;
        photoUrl: string | null;
        maxLocations: number;
    };
    urls: { save: string; preview: string; image: string };
}>();

const escapeHtml = (text: string): string =>
    text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

function startingRichText(): string {
    if (props.signature.format === 'rich') {
        return props.signature.body;
    }

    // An older plain text signature carries over, one paragraph per line.
    return props.signature.format === 'text'
        ? props.signature.body
              .split(/\r?\n/)
              .map((line) => `<p>${escapeHtml(line)}</p>`)
              .join('')
        : '';
}

const saved = props.signature.design;
const mode = ref<string>(
    props.signature.format === 'text' || props.signature.format === 'rich'
        ? 'rich'
        : 'template',
);
const template = ref(saved?.template ?? props.options.templates[0].key);

// Saved empty values come back as null.
const fields = ref<Fields>(
    saved
        ? {
              ...clone(props.options.defaults),
              ...Object.fromEntries(
                  Object.entries(clone(saved.fields)).map(([k, v]) => [
                      k,
                      v ?? (k === 'photo' ? null : k === 'locations' ? [] : ''),
                  ]),
              ),
          }
        : clone(props.options.defaults),
);
const photoUrl = ref(props.options.photoUrl);
const rich = ref(startingRichText());

const usesPhoto = computed(
    () =>
        props.options.templates.find((t) => t.key === template.value)?.photo ??
        false,
);

const textInputs: {
    key: 'name' | 'job_title' | 'company' | 'phones' | 'email' | 'website';
    label: string;
    placeholder: string;
    max: number;
}[] = [
    { key: 'name', label: 'Name', placeholder: 'Your full name', max: 100 },
    {
        key: 'job_title',
        label: 'Job title',
        placeholder: 'Manager (International Support & Coordination)',
        max: 150,
    },
    { key: 'company', label: 'Company', placeholder: '', max: 120 },
    {
        key: 'phones',
        label: 'Phone numbers',
        placeholder: '+8801700000000 , +8809617-100500',
        max: 150,
    },
    { key: 'email', label: 'Email', placeholder: '', max: 150 },
    {
        key: 'website',
        label: 'Website',
        placeholder: 'rtlimmigration.com',
        max: 150,
    },
];

/* ---------- Pictures ---------- */

const MAX_SIDE = 600;
const uploading = ref(false);

/** Shrinks a large photo in the browser, so emails stay light. */
async function shrink(file: File): Promise<Blob> {
    const bitmap = await createImageBitmap(file);
    const scale = Math.min(1, MAX_SIDE / Math.max(bitmap.width, bitmap.height));

    if (scale === 1 && file.size <= 400 * 1024) {
        return file;
    }

    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);
    canvas
        .getContext('2d')
        ?.drawImage(bitmap, 0, 0, canvas.width, canvas.height);

    // PNG stays PNG so a logo keeps its see-through background.
    return new Promise((resolve) =>
        canvas.toBlob((blob) => resolve(blob ?? file), file.type, 0.85),
    );
}

async function upload(
    file: File,
): Promise<{ path: string; url: string } | null> {
    if (!['image/jpeg', 'image/png'].includes(file.type)) {
        toast.error('Choose a JPG or PNG picture.');

        return null;
    }

    uploading.value = true;

    try {
        const data = new FormData();
        const extension = file.type === 'image/png' ? 'png' : 'jpg';
        data.append('image', await shrink(file), `signature.${extension}`);

        // The browser sets the multipart content type itself.
        const requestHeaders = headers();
        delete requestHeaders['Content-Type'];
        const response = await fetch(props.urls.image, {
            method: 'POST',
            headers: requestHeaders,
            body: data,
        });
        const result = await response.json().catch(() => null);

        if (!response.ok) {
            toast.error(
                result?.message ?? 'The picture could not be uploaded.',
            );

            return null;
        }

        return result;
    } catch {
        toast.error('The picture could not be uploaded.');

        return null;
    } finally {
        uploading.value = false;
    }
}

const uploadForText = async (file: File): Promise<string | null> =>
    (await upload(file))?.url ?? null;

async function choosePhoto(event: Event): Promise<void> {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    input.value = '';
    const result = file ? await upload(file) : null;

    if (result) {
        fields.value.photo = result.path;
        photoUrl.value = result.url;
    }
}

/* ---------- Template preview ---------- */

const previewHtml = ref('');
let timer: ReturnType<typeof setTimeout> | undefined;
let latest = 0;

async function refreshPreview(): Promise<void> {
    const mine = ++latest;

    try {
        const response = await fetch(props.urls.preview, {
            method: 'POST',
            headers: { ...headers(), 'Content-Type': 'application/json' },
            body: JSON.stringify({
                template: template.value,
                fields: fields.value,
            }),
        });

        if (mine === latest && response.ok) {
            previewHtml.value = (await response.json()).html;
        }
    } catch {
        // The preview is a convenience; saving still checks everything.
    }
}

if (typeof window !== 'undefined') {
    watch(
        [template, fields],
        () => {
            clearTimeout(timer);
            timer = setTimeout(refreshPreview, 350);
        },
        { deep: true },
    );
    refreshPreview();
}

onBeforeUnmount(() => clearTimeout(timer));

/* ---------- Save, copy, remove ---------- */

const form = useForm({
    format: 'template',
    template: '',
    fields: clone(props.options.defaults) as Fields,
    body: '',
});

const snapshot = (): string =>
    JSON.stringify(
        mode.value === 'template'
            ? [mode.value, template.value, fields.value]
            : [mode.value, rich.value],
    );
const savedSnapshot = ref(props.signature.format ? snapshot() : '');
const unsaved = computed(() => snapshot() !== savedSnapshot.value);

function save(): void {
    const sent = snapshot();
    form.format = mode.value;
    form.template = template.value;
    form.fields = clone(fields.value);
    form.body = rich.value;
    form.put(props.urls.save, {
        preserveScroll: true,
        onSuccess: () => (savedSnapshot.value = sent),
    });
}

const errors = computed(() => form.errors as Record<string, string>);
const firstError = computed(() => Object.values(errors.value)[0]);

const removeOpen = ref(false);

function remove(): void {
    form.format = 'text';
    form.body = '';
    form.put(props.urls.save, {
        preserveScroll: true,
        onSuccess: () => {
            mode.value = 'template';
            fields.value = clone(props.options.defaults);
            photoUrl.value = null;
            rich.value = '';
            savedSnapshot.value = '';
        },
        onFinish: () => (removeOpen.value = false),
    });
}

/** Copies the saved signature with its formatting, to paste into webmail. */
async function copy(): Promise<void> {
    const html = props.signature.html;
    const plain = new DOMParser().parseFromString(
        html.replace(/<\/(div|p|tr)>|<br>/g, '$&\n'),
        'text/html',
    ).body.textContent;

    try {
        await navigator.clipboard.write([
            new ClipboardItem({
                'text/html': new Blob([html], { type: 'text/html' }),
                'text/plain': new Blob([plain ?? ''], { type: 'text/plain' }),
            }),
        ]);
        toast.success('Signature copied. Paste it into your signature box.');
    } catch {
        toast.error('Your browser did not allow copying.');
    }
}
</script>

<template>
    <PanelCard
        title="My signature"
        description="Added under emails you send from the system. For webmail, save it here, copy it and paste it into the webmail signature box."
    >
        <PanelTabs
            v-model="mode"
            label="Signature type"
            :tabs="[
                { key: 'template', label: 'Ready-made templates' },
                { key: 'rich', label: 'Write my own' },
            ]"
        />

        <form class="flex flex-col gap-4" @submit.prevent="save">
            <div v-if="mode === 'template'" class="grid gap-5 xl:grid-cols-2">
                <div class="flex flex-col gap-4">
                    <fieldset>
                        <legend
                            class="mb-1.5 text-xs font-bold text-secondary-foreground"
                        >
                            Template
                        </legend>
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                v-for="option in options.templates"
                                :key="option.key"
                                type="button"
                                class="rounded-md border px-3 py-2 text-left text-[13px]"
                                :class="
                                    template === option.key
                                        ? 'border-primary bg-primary/10 font-bold text-primary'
                                        : 'border-input hover:bg-muted'
                                "
                                :aria-pressed="template === option.key"
                                @click="template = option.key"
                            >
                                {{ option.label }}
                            </button>
                        </div>
                    </fieldset>

                    <div v-if="usesPhoto" class="flex items-center gap-3">
                        <img
                            v-if="fields.photo && photoUrl"
                            :src="photoUrl"
                            alt="Your signature photo"
                            class="size-16 rounded-md border object-cover"
                        />
                        <span
                            v-else
                            class="grid size-16 place-items-center rounded-md border border-dashed text-muted-foreground"
                            aria-hidden="true"
                            ><AppIcon name="person" :size="26"
                        /></span>
                        <div class="flex flex-col items-start gap-1">
                            <label
                                class="cursor-pointer text-[13px] font-semibold text-primary focus-within:underline"
                            >
                                {{
                                    uploading
                                        ? 'Uploading…'
                                        : fields.photo
                                          ? 'Change photo'
                                          : 'Add photo'
                                }}
                                <input
                                    type="file"
                                    accept="image/jpeg,image/png"
                                    class="sr-only"
                                    :disabled="uploading"
                                    @change="choosePhoto"
                                />
                            </label>
                            <button
                                v-if="fields.photo"
                                type="button"
                                class="text-xs text-muted-foreground hover:underline"
                                @click="fields.photo = null"
                            >
                                Remove photo
                            </button>
                            <span class="text-[11px] text-muted-foreground"
                                >JPG or PNG. A logo works too.</span
                            >
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <FormField
                            v-for="input in textInputs"
                            :key="input.key"
                            v-slot="{ id }"
                            :label="input.label"
                            :error="errors[`fields.${input.key}`]"
                        >
                            <Input
                                :id="id"
                                v-model="fields[input.key]"
                                :maxlength="input.max"
                                :placeholder="input.placeholder"
                            />
                        </FormField>
                    </div>

                    <fieldset class="flex flex-col gap-2">
                        <legend
                            class="mb-1.5 text-xs font-bold text-secondary-foreground"
                        >
                            Office locations
                        </legend>
                        <div
                            v-for="(location, i) in fields.locations"
                            :key="i"
                            class="flex gap-2"
                        >
                            <Input
                                v-model="location.label"
                                class="w-20 shrink-0"
                                maxlength="20"
                                placeholder="BD"
                                :aria-label="`Location ${i + 1} short name`"
                            />
                            <Input
                                v-model="location.address"
                                maxlength="200"
                                placeholder="Address"
                                :aria-label="`Location ${i + 1} address`"
                            />
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                :aria-label="`Remove location ${i + 1}`"
                                @click="fields.locations.splice(i, 1)"
                                ><AppIcon name="delete" :size="18"
                            /></Button>
                        </div>
                        <Button
                            v-if="
                                fields.locations.length < options.maxLocations
                            "
                            type="button"
                            variant="outline"
                            size="sm"
                            class="self-start"
                            @click="
                                fields.locations.push({
                                    label: '',
                                    address: '',
                                })
                            "
                            ><AppIcon name="add" :size="16" /> Add
                            location</Button
                        >
                    </fieldset>
                </div>

                <div class="min-w-0">
                    <p
                        class="mb-1.5 text-xs font-bold text-secondary-foreground"
                    >
                        Preview
                    </p>
                    <!-- eslint-disable-next-line vue/no-v-html -- built and escaped server-side by App\Support\Email\SignatureDesigns -->
                    <div
                        class="pointer-events-none overflow-x-auto rounded-md border bg-white p-4 font-[Arial,Helvetica,sans-serif] text-[#111827]"
                        v-html="previewHtml"
                    />
                </div>
            </div>

            <SignatureRichText v-else v-model="rich" :upload="uploadForText" />

            <p v-if="firstError" class="text-xs text-danger" role="alert">
                {{ firstError }}
            </p>

            <div class="flex flex-wrap items-center gap-2">
                <Button
                    type="submit"
                    :disabled="form.processing || uploading || !unsaved"
                    >Save signature</Button
                >
                <Button
                    v-if="signature.format"
                    type="button"
                    variant="outline"
                    :disabled="unsaved"
                    @click="copy"
                    ><AppIcon name="content_copy" :size="16" /> Copy for
                    webmail</Button
                >
                <Button
                    v-if="signature.format"
                    type="button"
                    variant="ghost"
                    @click="removeOpen = true"
                    >Remove signature</Button
                >
                <span
                    v-if="signature.format && unsaved"
                    class="text-xs text-muted-foreground"
                    >Unsaved changes</span
                >
            </div>
        </form>

        <ConfirmDialog
            v-model:open="removeOpen"
            title="Remove your signature?"
            description="New emails will be sent without it. Emails already sent do not change."
            confirm-label="Remove"
            destructive
            :loading="form.processing"
            @confirm="remove"
        />
    </PanelCard>
</template>
