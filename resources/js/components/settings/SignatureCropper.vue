<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';

/**
 * Free-form crop: drag the frame to move it, drag any edge or corner to
 * resize it with no fixed ratio. Emits the cropped picture as a file.
 */
const props = defineProps<{ file: File; busy?: boolean }>();
const emit = defineEmits<{ crop: [file: File]; cancel: [] }>();

type Box = { x: number; y: number; w: number; h: number };
type Mode = 'move' | 'n' | 's' | 'e' | 'w' | 'nw' | 'ne' | 'sw' | 'se';

const MIN = 16;
const url = ref('');
const img = ref<HTMLImageElement | null>(null);
const view = ref({ w: 0, h: 0 });
const box = ref<Box>({ x: 0, y: 0, w: 0, h: 0 });
let drag: { mode: Mode; px: number; py: number; start: Box } | null = null;

watch(
    () => props.file,
    (file) => {
        URL.revokeObjectURL(url.value);
        url.value = URL.createObjectURL(file);
    },
    { immediate: true },
);
onBeforeUnmount(() => URL.revokeObjectURL(url.value));

function loaded(): void {
    const el = img.value;

    if (!el) {
        return;
    }

    view.value = { w: el.clientWidth, h: el.clientHeight };
    box.value = { x: 0, y: 0, w: el.clientWidth, h: el.clientHeight };
}

function begin(e: PointerEvent, mode: Mode): void {
    (e.currentTarget as HTMLElement).setPointerCapture(e.pointerId);
    drag = { mode, px: e.clientX, py: e.clientY, start: { ...box.value } };
}

function move(e: PointerEvent): void {
    if (!drag) {
        return;
    }

    const dx = e.clientX - drag.px;
    const dy = e.clientY - drag.py;
    const { w: W, h: H } = view.value;
    const s = drag.start;
    let { x, y, w, h } = s;

    if (drag.mode === 'move') {
        x = Math.min(Math.max(0, s.x + dx), W - s.w);
        y = Math.min(Math.max(0, s.y + dy), H - s.h);
    } else {
        if (drag.mode.includes('w')) {
            x = Math.min(Math.max(0, s.x + dx), s.x + s.w - MIN);
            w = s.x + s.w - x;
        }

        if (drag.mode.includes('e')) {
            w = Math.min(Math.max(MIN, s.w + dx), W - s.x);
        }

        if (drag.mode.includes('n')) {
            y = Math.min(Math.max(0, s.y + dy), s.y + s.h - MIN);
            h = s.y + s.h - y;
        }

        if (drag.mode.includes('s')) {
            h = Math.min(Math.max(MIN, s.h + dy), H - s.y);
        }
    }

    box.value = { x, y, w, h };
}

function end(): void {
    drag = null;
}

function whole(): void {
    box.value = { x: 0, y: 0, w: view.value.w, h: view.value.h };
}

function apply(): void {
    const el = img.value;

    if (!el) {
        return;
    }

    const kx = el.naturalWidth / view.value.w;
    const ky = el.naturalHeight / view.value.h;
    const sw = Math.round(box.value.w * kx);
    const sh = Math.round(box.value.h * ky);
    const canvas = document.createElement('canvas');
    canvas.width = sw;
    canvas.height = sh;
    const ctx = canvas.getContext('2d');

    if (!ctx) {
        emit('crop', props.file);

        return;
    }

    const type = props.file.type === 'image/png' ? 'image/png' : 'image/jpeg';

    if (type === 'image/jpeg') {
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, sw, sh);
    }

    ctx.drawImage(
        el,
        Math.round(box.value.x * kx),
        Math.round(box.value.y * ky),
        sw,
        sh,
        0,
        0,
        sw,
        sh,
    );
    canvas.toBlob(
        (blob) =>
            emit(
                'crop',
                blob ? new File([blob], props.file.name, { type }) : props.file,
            ),
        type,
        0.92,
    );
}

const handles: { mode: Mode; class: string }[] = [
    { mode: 'nw', class: '-top-1.5 -left-1.5 cursor-nwse-resize' },
    { mode: 'n', class: '-top-1.5 left-1/2 -translate-x-1/2 cursor-ns-resize' },
    { mode: 'ne', class: '-top-1.5 -right-1.5 cursor-nesw-resize' },
    {
        mode: 'e',
        class: 'top-1/2 -right-1.5 -translate-y-1/2 cursor-ew-resize',
    },
    { mode: 'se', class: '-right-1.5 -bottom-1.5 cursor-nwse-resize' },
    {
        mode: 's',
        class: '-bottom-1.5 left-1/2 -translate-x-1/2 cursor-ns-resize',
    },
    { mode: 'sw', class: '-bottom-1.5 -left-1.5 cursor-nesw-resize' },
    { mode: 'w', class: 'top-1/2 -left-1.5 -translate-y-1/2 cursor-ew-resize' },
];
</script>

<template>
    <div class="flex flex-col gap-3">
        <p class="text-xs text-muted-foreground">
            Drag the frame to move it. Drag an edge or corner to crop as you
            like.
        </p>
        <div
            class="relative w-fit max-w-full touch-none overflow-hidden rounded-lg border bg-white select-none"
        >
            <img
                ref="img"
                :src="url"
                alt="Signature to crop"
                class="block max-h-72 max-w-full"
                draggable="false"
                @load="loaded"
            />
            <div
                class="absolute cursor-move border-2 border-primary shadow-[0_0_0_9999px_rgba(0,0,0,0.45)]"
                :style="{
                    left: `${box.x}px`,
                    top: `${box.y}px`,
                    width: `${box.w}px`,
                    height: `${box.h}px`,
                }"
                @pointerdown.prevent="begin($event, 'move')"
                @pointermove="move"
                @pointerup="end"
                @pointercancel="end"
            >
                <span
                    v-for="handle in handles"
                    :key="handle.mode"
                    class="absolute size-3 rounded-sm border border-white bg-primary"
                    :class="handle.class"
                    @pointerdown.prevent.stop="begin($event, handle.mode)"
                    @pointermove="move"
                    @pointerup="end"
                    @pointercancel="end"
                />
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <Button type="button" :disabled="busy" @click="apply"
                >Crop and upload</Button
            >
            <Button type="button" variant="outline" @click="whole"
                >Reset frame</Button
            >
            <Button type="button" variant="ghost" @click="emit('cancel')"
                >Cancel</Button
            >
        </div>
    </div>
</template>
