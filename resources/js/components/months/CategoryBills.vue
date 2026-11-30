<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronDown, CircleDashed, Copy, CreditCard } from '@lucide/vue';
import { computed } from 'vue';
import { toast } from 'vue-sonner';
import CardStatementController from '@/actions/App/Http/Controllers/CardStatementController';
import StatusBadge from '@/components/months/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { categoryIcon } from '@/lib/categoryIcons';
import { billStatuses } from '@/lib/billStatus';
import { formatDay } from '@/lib/dates';
import { formatMoney } from '@/lib/money';
import { plural } from '@/lib/plural';
import { cn } from '@/lib/utils';
import type {
    BillData,
    CardSpendingData,
    CategoryIcon,
} from '@/types/generated';
import IconTile from '@/components/IconTile.vue';

const props = defineProps<{
    month: string;
    name: string;
    icon: CategoryIcon | null;
    bills: BillData[];
    cardSpending: CardSpendingData[];
    totalCents: number;
}>();
defineEmits<{ edit: [id: number] }>();
const isOpen = defineModel<boolean>('open', { required: true });

const meta = computed(() => {
    const count = (status: BillData['status']) =>
        props.bills.filter((bill) => bill.status === status).length;
    const pending = count('pending');
    const overdue = count('overdue');
    const transactions = props.cardSpending.reduce(
        (sum, row) => sum + row.transactionsCount,
        0,
    );
    const parts = [
        ...(props.bills.length > 0
            ? [plural(props.bills.length, 'conta', 'contas')]
            : []),
        ...(transactions > 0
            ? [
                  plural(
                      transactions,
                      'lançamento no cartão',
                      'lançamentos no cartão',
                  ),
              ]
            : []),
    ];

    if (pending > 0) {
        parts.push(plural(pending, 'pendente', 'pendentes'));
    }

    if (overdue > 0) {
        parts.push(plural(overdue, 'vencida', 'vencidas'));
    }

    return parts.join(' · ');
});

const billMeta = (bill: BillData) => {
    const when = {
        paid: `paga em ${formatDay(bill.paidOn ?? bill.dueDate)}`,
        pending: `vence ${formatDay(bill.dueDate)}`,
        overdue: `venceu ${formatDay(bill.dueDate)}`,
    }[bill.status];
    const person = bill.classification.personName
        ? ` · para ${bill.classification.personName}`
        : '';

    const expected =
        bill.paidCents !== null && bill.paidCents !== bill.expectedCents
            ? ` · previsto ${formatMoney(bill.expectedCents)}`
            : '';

    return `${bill.classification.paymentSourceName} · ${when}${expected}${person}`;
};

const spendingMeta = (row: CardSpendingData) => {
    const person = row.personName ? ` · para ${row.personName}` : '';

    return `${row.cardName} · ${plural(row.transactionsCount, 'lançamento', 'lançamentos')}${person}`;
};

const importUrl = (row: CardSpendingData) =>
    CardStatementController.create.url({
        query: { month: props.month, card: row.paymentSourceId },
    });

const copyBoleto = async (line: string) => {
    try {
        await navigator.clipboard.writeText(line);
        toast.success('Linha digitável copiada.');
    } catch {
        toast.error('Não foi possível copiar.');
    }
};
</script>

<template>
    <Collapsible
        v-model:open="isOpen"
        class="rounded-xl border border-border bg-card shadow-sm"
    >
        <h3>
            <CollapsibleTrigger
                class="flex w-full items-center justify-between gap-4 rounded-xl px-6 py-4 text-left focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
            >
                <span class="flex min-w-0 items-center gap-3">
                    <ChevronDown
                        :class="
                            cn(
                                'size-4 shrink-0 text-muted-foreground transition-transform',
                                !isOpen && '-rotate-90',
                            )
                        "
                        aria-hidden="true"
                    />
                    <IconTile
                        :icon="icon ? categoryIcon(icon) : CircleDashed"
                        :class="!icon && 'bg-pending-soft text-pending'"
                    />
                    <span class="flex min-w-0 flex-col">
                        <span class="text-base font-semibold tracking-tight">{{
                            name
                        }}</span>
                        <span class="text-sm text-muted-foreground">{{
                            meta
                        }}</span>
                    </span>
                </span>
                <span
                    class="text-base font-semibold tracking-tight tabular-nums"
                    >{{ formatMoney(totalCents) }}</span
                >
            </CollapsibleTrigger>
        </h3>
        <CollapsibleContent>
            <ul class="border-t border-border">
                <li
                    v-for="bill in bills"
                    :key="bill.id"
                    class="flex items-center gap-3 border-b border-border px-6 py-3 last:border-b-0 hover:bg-muted"
                >
                    <button
                        type="button"
                        class="min-w-0 flex-1 rounded-md text-left focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
                        :aria-label="`Abrir ${bill.name}`"
                        @click="$emit('edit', bill.id)"
                    >
                        <span class="flex items-center gap-2">
                            <span class="truncate font-medium">{{
                                bill.name
                            }}</span>
                            <span
                                v-if="bill.installment"
                                class="inline-flex h-6 shrink-0 items-center rounded-md border border-border px-2 text-xs font-medium tabular-nums"
                                >{{ bill.installment }}</span
                            >
                        </span>
                        <span class="block text-sm text-muted-foreground">{{
                            billMeta(bill)
                        }}</span>
                    </button>
                    <Button
                        v-if="bill.boletoLine"
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="`Copiar linha digitável de ${bill.name}`"
                        title="Copiar linha digitável"
                        @click="copyBoleto(bill.boletoLine)"
                    >
                        <Copy />
                    </Button>
                    <span
                        class="shrink-0 text-right font-medium tabular-nums sm:w-28"
                        >{{ formatMoney(bill.amountCents) }}</span
                    >
                    <span class="hidden w-24 shrink-0 justify-end sm:flex">
                        <StatusBadge
                            :tone="billStatuses[bill.status].tone"
                            :label="billStatuses[bill.status].label"
                        />
                    </span>
                </li>
                <li
                    v-for="row in cardSpending"
                    :key="row.key"
                    class="flex items-center gap-3 border-b border-border px-6 py-3 last:border-b-0 hover:bg-muted"
                >
                    <Link
                        :href="importUrl(row)"
                        class="min-w-0 flex-1 rounded-md focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
                        :aria-label="`Ver lançamentos de ${row.subcategoryName ?? 'Sem categoria'} no cartão ${row.cardName}`"
                    >
                        <span class="block truncate font-medium">{{
                            row.subcategoryName ?? 'Sem categoria'
                        }}</span>
                        <span class="block text-sm text-muted-foreground">{{
                            spendingMeta(row)
                        }}</span>
                    </Link>
                    <span
                        class="shrink-0 text-right font-medium tabular-nums sm:w-28"
                        >{{ formatMoney(row.totalCents) }}</span
                    >
                    <span class="hidden w-24 shrink-0 justify-end sm:flex">
                        <CreditCard
                            class="size-4 text-muted-foreground"
                            aria-hidden="true"
                        />
                    </span>
                </li>
            </ul>
        </CollapsibleContent>
    </Collapsible>
</template>
