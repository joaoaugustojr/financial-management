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

const pad = (value: number) => String(value).padStart(2, '0');

/** 0-based month → "jan" */
export function shortMonthName(index: number): string {
    return MONTH_NAMES[index].slice(0, 3);
}

/** "2027-01" or "2027-01-10" → { year: 2027, month: 0 } */
export function parseMonth(month: string): { year: number; month: number } {
    return {
        year: Number(month.slice(0, 4)),
        month: Number(month.slice(5, 7)) - 1,
    };
}

/** { 2027, 0 } → "2027-01", the value months travel as in forms and URLs. */
export function monthValue(year: number, month: number): string {
    return `${year}-${pad(month + 1)}`;
}

/** Today in the user's own timezone, as "2027-01-10". */
export function todayInput(): string {
    const now = new Date();

    return `${monthValue(now.getFullYear(), now.getMonth())}-${pad(now.getDate())}`;
}

/** The current month in the user's own timezone, as "2027-01". */
export function currentMonthInput(): string {
    return todayInput().slice(0, 7);
}

/** "2027-01-01" → "2027-01" */
export function monthToInput(month: string | null): string {
    return month ? month.slice(0, 7) : '';
}

/** "2027-01" → "janeiro" */
export function monthName(month: string): string {
    return MONTH_NAMES[parseMonth(month).month];
}

/** "2027-01" → "janeiro de 2027" */
export function formatMonthLong(month: string): string {
    return `${monthName(month)} de ${parseMonth(month).year}`;
}

const capitalize = (text: string) =>
    `${text.charAt(0).toUpperCase()}${text.slice(1)}`;

/** "2027-01" → "Janeiro" */
export function formatMonthName(month: string): string {
    return capitalize(monthName(month));
}

/** "2027-01" → "Jan", for chart axes */
export function formatShortMonthName(month: string): string {
    return capitalize(shortMonthName(parseMonth(month).month));
}

/** "2027-01" → "Janeiro 2027" */
export function formatMonthTitle(month: string): string {
    return `${formatMonthName(month)} ${parseMonth(month).year}`;
}

/** "2027-01-01" → "jan. de 2027" */
export function formatMonth(month: string): string {
    const { year, month: index } = parseMonth(month);

    return `${shortMonthName(index)}. de ${year}`;
}

/** "desde jan. de 2027" or "jan. de 2027 a dez. de 2027" */
export function formatPeriod(start: string, end: string | null): string {
    return end
        ? `${formatMonth(start)} a ${formatMonth(end)}`
        : `desde ${formatMonth(start)}`;
}

/** "2027-01-10" → "10/01" */
export function formatDay(date: string): string {
    return `${date.slice(8, 10)}/${date.slice(5, 7)}`;
}

/** "2027-01-10" → "10 jan" (where "10/01" could be read as an installment) */
export function formatShortDate(date: string): string {
    return `${Number(date.slice(8, 10))} ${shortMonthName(Number(date.slice(5, 7)) - 1)}`;
}

/** "2027-01-10" → "10/01/2027" */
export function formatDate(date: string): string {
    return `${formatDay(date)}/${date.slice(0, 4)}`;
}
