import type { Ref } from 'vue';

export const REGISTRY_EDITOR_ID = 'registry-editor';

export function useEditorFocus(editingId: Ref<number | null>) {
    return (id: number | null) => {
        editingId.value = id;
        document
            .getElementById(REGISTRY_EDITOR_ID)
            ?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    };
}
