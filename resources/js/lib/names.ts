/** Registry names are unique ignoring case and accents, as the server checks them. */
export function sameName(a: string, b: string): boolean {
    return a.localeCompare(b, 'pt-BR', { sensitivity: 'base' }) === 0;
}

/** "Fulano" → " · para Fulano", the suffix for whom an expense is ("para quem"). */
export function forPerson(personName: string | null): string {
    return personName ? ` · para ${personName}` : '';
}
