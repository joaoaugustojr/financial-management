const label = new Intl.DateTimeFormat('pt-BR', {
    month: 'short',
    year: 'numeric',
    timeZone: 'UTC',
});

/** "2027-01-01" → "jan. de 2027" */
export function formatMonth(month: string): string {
    return label.format(new Date(`${month.slice(0, 7)}-01T00:00:00Z`));
}

/** "2027-01-01" → "2027-01", the value of an <input type="month">. */
export function monthToInput(month: string | null): string {
    return month ? month.slice(0, 7) : '';
}

/** The current month in the user's own timezone, as "2027-01". */
export function currentMonthInput(): string {
    const now = new Date();

    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
}

/** "desde jan. de 2027" or "jan. de 2027 a dez. de 2027" */
export function formatPeriod(start: string, end: string | null): string {
    return end
        ? `${formatMonth(start)} a ${formatMonth(end)}`
        : `desde ${formatMonth(start)}`;
}
