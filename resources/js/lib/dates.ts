const MONTH_NAMES = [
    'janeiro',
    'fevereiro',
    'março',
    'abril',
    'maio',
    'junho',
    'julho',
    'agosto',
    'setembro',
    'outubro',
    'novembro',
    'dezembro',
];

/** Today in the user's own timezone, as "2027-01-10". */
export function todayInput(): string {
    const now = new Date();

    return [
        now.getFullYear(),
        String(now.getMonth() + 1).padStart(2, '0'),
        String(now.getDate()).padStart(2, '0'),
    ].join('-');
}

/** "2027-01-10" → "10/01" */
export function formatDay(date: string): string {
    return `${date.slice(8, 10)}/${date.slice(5, 7)}`;
}

/** "2027-01-10" → "10/01/2027" */
export function formatDate(date: string): string {
    return `${formatDay(date)}/${date.slice(0, 4)}`;
}

/** 0-based month → "janeiro" */
export function monthName(index: number): string {
    return MONTH_NAMES[index];
}

/** "2027-01" → { year: 2027, month: 0 } */
export function parseMonth(month: string): { year: number; month: number } {
    return {
        year: Number(month.slice(0, 4)),
        month: Number(month.slice(5, 7)) - 1,
    };
}
