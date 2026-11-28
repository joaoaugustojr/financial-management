import type { Ref } from 'vue';
import { ref, watch } from 'vue';

/**
 * Which record the editor dialog shows: none open, a new one, or an existing id.
 * When the open record leaves the list (deleted, or archived while archived ones
 * are hidden) the dialog closes and keeps showing it while it animates out.
 */
export function useRegistryEditor<TRecord extends { id: number }>(
    records: () => TRecord[],
) {
    const isOpen = ref(false);
    const editingId = ref<number | null>(null);
    const editing = ref(null) as Ref<TRecord | null>;

    watch(
        [records, editingId],
        () => {
            if (editingId.value === null) {
                editing.value = null;

                return;
            }

            const found = records().find(
                (record) => record.id === editingId.value,
            );

            if (found) {
                editing.value = found;
            } else {
                isOpen.value = false;
            }
        },
        { immediate: true },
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
