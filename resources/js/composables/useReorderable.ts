import { ref } from 'vue';
import type { Ref } from 'vue';

/**
 * Drag-and-drop and keyboard (Arrow Up/Down on the handle) reordering of a local
 * list. `commit` receives the ids in the new order once a move ends.
 */
export function useReorderable<T extends { id: number }>(
    items: Ref<T[]>,
    commit: (ids: number[]) => void,
) {
    const draggingId = ref<number | null>(null);
    let startOrder = '';

    const ids = () => items.value.map((item) => item.id);

    const move = (from: number, to: number) => {
        if (from < 0 || to < 0 || to >= items.value.length || from === to) {
            return;
        }

        const next = [...items.value];
        const [moved] = next.splice(from, 1);
        next.splice(to, 0, moved);
        items.value = next;
    };

    const finish = () => {
        draggingId.value = null;

        if (ids().join() !== startOrder) {
            commit(ids());
        }
    };

    return {
        draggingId,
        onDragStart(item: T, event: DragEvent) {
            draggingId.value = item.id;
            startOrder = ids().join();
            event.dataTransfer?.setData('text/plain', String(item.id));
        },
        onDragOver(target: T) {
            if (draggingId.value === null) {
                return;
            }

            const list = ids();
            move(list.indexOf(draggingId.value), list.indexOf(target.id));
        },
        onDragEnd: finish,
        onHandleKey(item: T, event: KeyboardEvent) {
            const step = { ArrowUp: -1, ArrowDown: 1 }[event.key];

            if (!step) {
                return;
            }

            event.preventDefault();
            startOrder = ids().join();
            const index = ids().indexOf(item.id);
            move(index, index + step);
            finish();
        },
    };
}
