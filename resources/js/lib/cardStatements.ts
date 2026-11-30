import CardStatementController from '@/actions/App/Http/Controllers/CardStatementController';

export function statementImportUrl(
    month: string | null,
    cardId: number | null,
): string {
    return CardStatementController.create.url({
        query: { month, card: cardId },
    });
}
