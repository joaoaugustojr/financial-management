import type { BillStatus } from '@/types/generated';

export const billStatuses: Record<
    BillStatus,
    { label: string; tone: 'positive' | 'pending' | 'negative' }
> = {
    paid: { label: 'Paga', tone: 'positive' },
    pending: { label: 'Pendente', tone: 'pending' },
    overdue: { label: 'Vencida', tone: 'negative' },
};
