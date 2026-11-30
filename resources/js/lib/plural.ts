/** plural(1, 'conta', 'contas') → "1 conta" */
export function plural(count: number, one: string, many: string): string {
    return `${count} ${count === 1 ? one : many}`;
}
