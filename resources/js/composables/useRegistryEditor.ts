import { computed, ref } from 'vue';

/** Which record the editor dialog shows: none open, a new one, or an existing id. */
export function useRegistryEditor<TRecord extends { id: number }>(
    records: () => TRecord[],
) {
    const isOpen = ref(false);
    const editingId = ref<number | null>(null);
    const editing = computed(
        () => records().find((record) => record.id === editingId.value) ?? null,
    );

    return {
        isOpen,
        editing,
        isEditing: (id: number) => isOpen.value && editingId.value === id,
        openNew() {
            editingId.value = null;
            isOpen.value = true;
        },
        openEdit(id: number) {
            editingId.value = id;
            isOpen.value = true;
        },
        close() {
            isOpen.value = false;
        },
    };
}
