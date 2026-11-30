function getInitial(name: string): string {
    return Array.from(name)[0] ?? '';
}

export function getInitials(fullName?: string): string {
    if (!fullName) {
        return '';
    }

    // A note in parentheses ("Aline Prata (Esposa)") is not part of the name.
    const names = fullName
        .replace(/\([^)]*\)?/gu, ' ')
        .trim()
        .split(/\s+/u)
        .filter(Boolean);

    if (names.length === 0) {
        return '';
    }

    if (names.length === 1) {
        return getInitial(names[0]).toUpperCase();
    }

    return `${getInitial(names[0])}${getInitial(names[names.length - 1])}`.toUpperCase();
}
