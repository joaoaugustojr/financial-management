import { Banknote, Barcode, CreditCard, QrCode, Repeat } from '@lucide/vue';
import type { Component } from 'vue';
import type { PaymentKind } from '@/types/paymentSources';

export const paymentKinds: Record<
    PaymentKind,
    { label: string; icon: Component }
> = {
    credit_card: { label: 'Cartão de crédito', icon: CreditCard },
    boleto: { label: 'Boleto', icon: Barcode },
    pix: { label: 'PIX', icon: QrCode },
    auto_debit: { label: 'Débito automático', icon: Repeat },
    cash: { label: 'Dinheiro', icon: Banknote },
};
