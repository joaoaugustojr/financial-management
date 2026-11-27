export type PaymentKind =
    | 'credit_card'
    | 'boleto'
    | 'pix'
    | 'auto_debit'
    | 'cash';

export type PaymentSource = {
    id: number;
    name: string;
    kind: PaymentKind;
    closingDay: number | null;
    dueDay: number | null;
    archived: boolean;
};
