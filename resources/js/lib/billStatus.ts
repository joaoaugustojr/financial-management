import { todayInput } from '@/lib/dates';
import type { BillStatus } from '@/types/generated';

type StatusBadge = { label: string; tone: 'positive' | 'pending' | 'negative' };

export const billStatuses: Record<BillStatus, StatusBadge> = {
    paid: { label: 'Paga', tone: 'positive' },
    pending: { label: 'Pendente', tone: 'pending' },
    overdue: { label: 'Vencida', tone: 'negative' },
};

/** A pending bill whose due date is today, in the user's own timezone. */
export const isDueToday = (status: BillStatus, dueDate: string): boolean =>
    status === 'pending' && dueDate === todayInput();

/** The status badge, flagging a pending bill that is due today. */
export const billBadge = (status: BillStatus, dueDate: string): StatusBadge =>
    isDueToday(status, dueDate)
        ? { label: 'Vence hoje', tone: 'negative' }
        : billStatuses[status];
