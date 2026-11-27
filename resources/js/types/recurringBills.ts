import type { CategoryIconName } from '@/types/categories';
import type { PaymentKind } from '@/types/paymentSources';

export type RecurringBill = {
    id: number;
    name: string;
    subcategoryId: number;
    subcategoryName: string;
    categoryName: string;
    categoryIcon: CategoryIconName;
    personId: number | null;
    personName: string | null;
    paymentSourceId: number;
    paymentSourceName: string;
    paymentKind: PaymentKind;
    expectedCents: number;
    dueDay: number;
    startsMonth: string;
    endsMonth: string | null;
    isActive: boolean;
};
