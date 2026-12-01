export type PickerField = 'subcategory' | 'person_id' | 'reimbursed_by_id';

/** Keys that open a picker on the focused row of the categorization list. */
export const pickerShortcuts: {
    key: string;
    field: PickerField;
    label: string;
}[] = [
    { key: 'Enter', field: 'subcategory', label: 'subcategoria' },
    { key: 'P', field: 'person_id', label: 'para quem' },
    { key: 'R', field: 'reimbursed_by_id', label: 'reembolsado por' },
];

/** Splits a group into its transactions, or joins them back. */
export const splitShortcut = { key: 'D', label: 'desagrupar' };

/** Every shortcut of the categorization list, as the screen lists them. */
export const categorizeHints = [
    { key: '↑ ↓', label: 'mover' },
    { key: 'Espaço', label: 'selecionar' },
    ...pickerShortcuts,
    splitShortcut,
];

export function pickerFieldFor(key: string): PickerField | null {
    return (
        pickerShortcuts.find(
            (shortcut) => shortcut.key.toLowerCase() === key.toLowerCase(),
        )?.field ?? null
    );
}
