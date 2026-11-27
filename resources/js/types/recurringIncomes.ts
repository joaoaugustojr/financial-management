export type RecurringIncome = {
    id: number;
    name: string;
    expectedCents: number;
    dayOfMonth: number;
    startsMonth: string;
    endsMonth: string | null;
    isActive: boolean;
};
