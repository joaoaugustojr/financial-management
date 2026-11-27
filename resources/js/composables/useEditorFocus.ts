import type { Ref } from 'vue';

/**
 * Selects a row for the side editor; on narrow screens (editor below the list)
 * it also scrolls the editor into view.
 */
export function useEditorFocus(
    editingId: Ref<number | null>,
    editorId: string,
) {
    return (id: number | null) => {
        editingId.value = id;

        if (window.matchMedia('(max-width: 1023px)').matches) {
            document
                .getElementById(editorId)
                ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    };
}
