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
