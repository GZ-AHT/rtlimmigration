<script setup lang="ts">
import Image from '@tiptap/extension-image';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import { onBeforeUnmount, ref, watch } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';

/**
 * A small editor for a hand-written signature: bold, italic, underline,
 * links and pictures. The server cleans the HTML again on save.
 */
const props = defineProps<{
    upload: (file: File) => Promise<string | null>;
}>();
const model = defineModel<string>({ default: '' });

const IMAGE_WIDTH = 180;
const fileInput = ref<HTMLInputElement | null>(null);

const editor = useEditor({
    content: model.value,
    extensions: [
        StarterKit.configure({
            heading: false,
            codeBlock: false,
            code: false,
            blockquote: false,
            link: {
                openOnClick: false,
                autolink: true,
                protocols: ['mailto', 'tel'],
            },
        }),
        Image,
    ],
    editorProps: {
        attributes: {
            class: 'signature-text min-h-40 focus:outline-none',
            role: 'textbox',
            'aria-multiline': 'true',
            'aria-label': 'Email signature',
        },
    },
    onUpdate: ({ editor: e }) => {
        model.value = e.isEmpty ? '' : e.getHTML();
    },
});

watch(model, (value) => {
    const e = editor.value;

    if (e && value !== e.getHTML() && !(value === '' && e.isEmpty)) {
        e.commands.setContent(value || '', { emitUpdate: false });
    }
});

onBeforeUnmount(() => editor.value?.destroy());

function setLink(): void {
    const e = editor.value;

    if (!e) {
        return;
    }

    const previous = (e.getAttributes('link').href as string | undefined) ?? '';
    const url = window.prompt('Link address (https://…, mailto:…)', previous);

    if (url === null) {
        return;
    }

    if (url.trim() === '') {
        e.chain().focus().extendMarkRange('link').unsetLink().run();
    } else if (/^(https?:\/\/|mailto:|tel:)/i.test(url.trim())) {
        e.chain()
            .focus()
            .extendMarkRange('link')
            .setLink({ href: url.trim() })
            .run();
    } else {
        window.alert('Use a full https:// address, or mailto: / tel:.');
    }
}

async function addImage(event: Event): Promise<void> {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    input.value = '';

    if (!file) {
        return;
    }

    const url = await props.upload(file);

    if (url) {
        editor.value
            ?.chain()
            .focus()
            .setImage({ src: url, alt: '', width: IMAGE_WIDTH })
            .run();
    }
}

const tools = [
    {
        icon: 'format_bold',
        label: 'Bold',
        mark: 'bold',
        run: () => editor.value?.chain().focus().toggleBold().run(),
    },
    {
        icon: 'format_italic',
        label: 'Italic',
        mark: 'italic',
        run: () => editor.value?.chain().focus().toggleItalic().run(),
    },
    {
        icon: 'format_underlined',
        label: 'Underline',
        mark: 'underline',
        run: () => editor.value?.chain().focus().toggleUnderline().run(),
    },
    { icon: 'link', label: 'Link', mark: 'link', run: setLink },
    {
        icon: 'image',
        label: 'Add picture',
        mark: null,
        run: () => fileInput.value?.click(),
    },
    {
        icon: 'undo',
        label: 'Undo',
        mark: null,
        run: () => editor.value?.chain().focus().undo().run(),
    },
    {
        icon: 'redo',
        label: 'Redo',
        mark: null,
        run: () => editor.value?.chain().focus().redo().run(),
    },
];
</script>

<template>
    <div class="overflow-hidden rounded-md border border-input bg-background">
        <div
            class="flex flex-wrap gap-0.5 border-b border-border bg-muted/40 px-1.5 py-1"
            role="toolbar"
            aria-label="Text formatting"
        >
            <button
                v-for="tool in tools"
                :key="tool.label"
                type="button"
                class="grid size-8 place-items-center rounded hover:bg-muted"
                :class="
                    tool.mark && editor?.isActive(tool.mark)
                        ? 'bg-muted text-primary'
                        : 'text-foreground'
                "
                :aria-label="tool.label"
                :aria-pressed="
                    tool.mark ? !!editor?.isActive(tool.mark) : undefined
                "
                :title="tool.label"
                @click="tool.run"
            >
                <AppIcon :name="tool.icon" :size="18" />
            </button>
        </div>
        <!-- White like the email it will sit in, also in dark mode. -->
        <EditorContent
            :editor="editor"
            class="overflow-x-auto bg-white px-3.5 py-3 text-[14px] text-[#111827]"
        />
        <input
            ref="fileInput"
            type="file"
            accept="image/jpeg,image/png"
            class="hidden"
            @change="addImage"
        />
    </div>
</template>

<style>
.signature-text {
    line-height: 1.5;
}
.signature-text p {
    margin: 0 0 4px;
}
.signature-text ul {
    list-style: disc;
    padding-left: 1.4em;
}
.signature-text ol {
    list-style: decimal;
    padding-left: 1.4em;
}
.signature-text a {
    color: #1d4ed8;
    text-decoration: underline;
}
.signature-text img {
    max-width: 100%;
    height: auto;
}
.signature-text img.ProseMirror-selectednode {
    outline: 2px solid #1d4ed8;
}
</style>
