/** Lowercase, accent-free text, so "farmácia" matches "FARMACIA". */
export function normalizeSearch(text: string): string {
    return text
        .trim()
        .toLocaleLowerCase('pt-BR')
        .normalize('NFD')
        .replace(/\p{Diacritic}/gu, '');
}
