import type { ClassificationData } from '@/types/generated';

/** Form fields of ClassificationFields, from a saved classification (or blank). */
export function classificationForm(classification: ClassificationData | null) {
    return {
        subcategory_id: classification?.subcategoryId.toString() ?? '',
        person_id: classification?.personId?.toString() ?? null,
        payment_source_id: classification?.paymentSourceId.toString() ?? null,
    };
}
