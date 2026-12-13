import { ref } from 'vue';

/** Drag files from the computer onto an area: bind `dragging` and `handlers`. */
export function useFileDrop(onFiles: (files: File[]) => void) {
    const dragging = ref(false);
    const hasFiles = (event: DragEvent): boolean =>
        event.dataTransfer?.types.includes('Files') ?? false;

    function over(event: DragEvent): void {
        if (!hasFiles(event)) {
            return;
        }

        event.preventDefault();
        dragging.value = true;
    }

    function leave(event: DragEvent): void {
        // Moving between children also fires dragleave.
        const area = event.currentTarget as HTMLElement;

        if (!area.contains(event.relatedTarget as Node | null)) {
            dragging.value = false;
        }
    }

    function drop(event: DragEvent): void {
        if (!hasFiles(event)) {
            return;
        }

        event.preventDefault();
        dragging.value = false;
        onFiles(Array.from(event.dataTransfer?.files ?? []));
    }

    return {
        dragging,
        handlers: {
            dragenter: over,
            dragover: over,
            dragleave: leave,
            drop,
        },
    };
}
