import type { CategoryIconName } from '@/types/categories';
import type { PaymentKind } from '@/types/paymentSources';

export type InstallmentOrigin = 'manual' | 'card' | 'invoice_split';

export type InstallmentPlan = {
    id: number;
    origin: InstallmentOrigin;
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
    installmentCents: number;
    installmentsCount: number;
    dueCount: number;
    firstMonth: string;
    lastMonth: string;
    dueDay: number | null;
};
