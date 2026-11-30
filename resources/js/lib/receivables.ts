import {
    formatDay,
    formatDate,
    formatMonthTitle,
    monthName,
} from '@/lib/dates';
import { formatMoney } from '@/lib/money';
import { plural } from '@/lib/plural';
import type {
    ReceivableItemData,
    ReceivablePersonData,
    ReceivableStatus,
} from '@/types/generated';

export const receivableStatuses: Record<
    ReceivableStatus,
    { label: string; tone: 'positive' | 'pending' | 'negative' | null }
> = {
    received: { label: 'Recebido', tone: 'positive' },
    partial: { label: 'Parcial', tone: 'pending' },
    pending: { label: 'Pendente', tone: 'pending' },
    overdue: { label: 'Vencido', tone: 'negative' },
    expected: { label: 'Previsto', tone: null },
};

export const isSettled = (item: ReceivableItemData): boolean =>
    item.status === 'received';

/** "Óculos", "Farmácia" or, for several charges on one invoice, "3 lançamentos no cartão" */
export const itemName = (item: ReceivableItemData): string =>
    item.name ??
    `${plural(item.transactionsCount ?? 0, 'lançamento', 'lançamentos')} no cartão`;

const itemTitle = (item: ReceivableItemData): string =>
    item.installment ? `${itemName(item)} ${item.installment}` : itemName(item);

/** "Junho 2027 · Nubank · previsto" or "10/03/2027 · combinado para 30/05" */
export function itemMeta(item: ReceivableItemData): string {
    if (item.loan) {
        return [
            formatDate(item.loan.lentOn),
            item.loan.dueOn
                ? `combinado para ${formatDay(item.loan.dueOn)}`
                : '',
        ]
            .filter(Boolean)
            .join(' · ');
    }

    return [
        item.month ? formatMonthTitle(item.month) : '',
        item.cardName ?? '',
        item.status === 'expected' ? 'previsto' : '',
    ]
        .filter(Boolean)
        .join(' · ');
}

/** How a debt is named in a sentence: "maio", "Óculos 1/3", "Empréstimo". */
const shortLabel = (item: ReceivableItemData): string =>
    item.month && !item.installment ? monthName(item.month) : itemTitle(item);

/** Open debts in the order a repayment pays them: the server sends them oldest first. */
const openItems = (person: ReceivablePersonData) =>
    person.items.filter((item) => item.openCents > 0);

/**
 * What a repayment of `cents` would pay off, the same way the server spreads it:
 * "Quita maio (R$ 213,40) e abate R$ 86,60 de junho. Restam R$ 93,40."
 */
export function repaymentPreview(
    person: ReceivablePersonData,
    cents: number,
): string {
    if (cents > person.openCents) {
        return `Passa do que ${person.name} deve (${formatMoney(person.openCents)}).`;
    }

    let left = cents;
    const settled: string[] = [];
    let partial = '';

    for (const item of openItems(person)) {
        if (left === 0) {
            break;
        }

        const open = item.openCents;

        if (left >= open) {
            settled.push(`${shortLabel(item)} (${formatMoney(open)})`);
            left -= open;
        } else {
            partial = `abate ${formatMoney(left)} de ${shortLabel(item)}`;
            left = 0;
        }
    }

    const parts = [
        settled.length > 0 ? `Quita ${settled.join(', ')}` : '',
        partial,
    ].filter(Boolean);
    const remaining = person.openCents - cents;
    const sentence = parts.join(' e ');

    return `${sentence.charAt(0).toUpperCase()}${sentence.slice(1)}. ${
        remaining === 0
            ? 'Não resta nada.'
            : `Restam ${formatMoney(remaining)}.`
    }`;
}

/** The text sent to the person, listing what is still open. */
export function debtSummary(person: ReceivablePersonData): string {
    const lines = openItems(person).map((item) => {
        const partial =
            item.receivedCents > 0
                ? ` (já recebido ${formatMoney(item.receivedCents)} de ${formatMoney(item.amountCents)})`
                : '';

        return `• ${itemTitle(item)} · ${itemMeta(item)}: ${formatMoney(item.openCents)}${partial}`;
    });

    return [
        `${person.name}, segue o que está em aberto:`,
        ...lines,
        `Total: ${formatMoney(person.openCents)}`,
    ].join('\n');
}
