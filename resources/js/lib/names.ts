/** Registry names are unique ignoring case and accents, as the server checks them. */
export function sameName(a: string, b: string): boolean {
    return a.localeCompare(b, 'pt-BR', { sensitivity: 'base' }) === 0;
}
