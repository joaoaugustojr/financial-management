const currency = new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
});

const plain = new Intl.NumberFormat('pt-BR', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
});

/** 123456 → "R$ 1.234,56" */
export function formatMoney(cents: number): string {
    return currency.format(cents / 100);
}

/** 123456 → "1.234,56", the format money inputs accept. */
export function centsToInput(cents: number): string {
    return plain.format(cents / 100);
}

/** 123456 → "+ R$ 1.234,56", -500 → "− R$ 5,00" */
export function formatSignedMoney(cents: number): string {
    return `${cents < 0 ? '−' : '+'} ${formatMoney(Math.abs(cents))}`;
}

/** "1.234,56" (as MoneyInput formats it, always with cents) → 123456 */
export function inputToCents(input: string): number {
    return Number(input.replace(/\D/g, '')) || 0;
}
