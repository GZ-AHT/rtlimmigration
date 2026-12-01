import { computed, ref, watch } from 'vue';

/** Ticked rows of a list. Rows that leave the list are unticked. */
export function useSelection(available: () => number[]) {
    const picked = ref<number[]>([]);

    watch(available, (ids) => {
        picked.value = picked.value.filter((id) => ids.includes(id));
    });

    const all = computed(
        () =>
            available().length > 0 &&
            picked.value.length === available().length,
    );

    return {
        picked,
        all,
        has: (id: number): boolean => picked.value.includes(id),
        toggle(id: number, on: boolean): void {
            picked.value = on
                ? [...new Set([...picked.value, id])]
                : picked.value.filter((p) => p !== id);
        },
        toggleAll(on: boolean): void {
            picked.value = on ? [...available()] : [];
        },
        clear(): void {
            picked.value = [];
        },
    };
}
