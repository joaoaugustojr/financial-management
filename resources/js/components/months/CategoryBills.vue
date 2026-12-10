<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronDown, CircleDashed, Copy, Tags } from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import StatusBadge from '@/components/months/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { categoryIcon } from '@/lib/categoryIcons';
import { billBadge, billStatuses, isDueToday } from '@/lib/billStatus';
import { statementImportUrl } from '@/lib/cardStatements';
import { formatDay, formatShortDate } from '@/lib/dates';
import { formatMoney } from '@/lib/money';
import { forPerson } from '@/lib/names';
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
        pending: isDueToday(bill.status, bill.dueDate)
            ? 'vence hoje'
            : `vence ${formatDay(bill.dueDate)}`,
        overdue: `venceu ${formatDay(bill.dueDate)}`,
    }[bill.status];
    const person = forPerson(bill.classification.personName);

    const expected =
        bill.paidCents !== null && bill.paidCents !== bill.expectedCents
            ? ` · previsto ${formatMoney(bill.expectedCents)}`
            : '';

    return `${bill.classification.paymentSourceName} · ${when}${expected}${person}`;
};

const spendingMeta = (row: CardSpendingData) => {
    const person = forPerson(row.personName);

    return `${row.cardName} · ${plural(row.transactionsCount, 'lançamento', 'lançamentos')}${person}`;
};

const expanded = ref(new Set<string>());
const toggleRow = (key: string) => {
    const next = new Set(expanded.value);

    if (next.has(key)) {
        next.delete(key);
    } else {
        next.add(key);
    }

    expanded.value = next;
};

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
                            v-bind="billBadge(bill.status, bill.dueDate)"
                        />
                    </span>
                </li>
                <li
                    v-for="row in cardSpending"
                    :key="row.key"
                    class="border-b border-border last:border-b-0"
                >
                    <button
                        type="button"
                        class="flex w-full items-center gap-3 px-6 py-3 text-left hover:bg-muted focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
                        :aria-expanded="expanded.has(row.key)"
                        @click="toggleRow(row.key)"
                    >
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-1.5">
                                <span class="truncate font-medium">{{
                                    row.subcategoryName ?? 'Sem categoria'
                                }}</span>
                                <ChevronDown
                                    :class="
                                        cn(
                                            'size-4 shrink-0 text-muted-foreground transition-transform',
                                            !expanded.has(row.key) &&
                                                '-rotate-90',
                                        )
                                    "
                                    aria-hidden="true"
                                />
                            </span>
                            <span class="block text-sm text-muted-foreground">{{
                                spendingMeta(row)
                            }}</span>
                        </span>
                        <span
                            class="shrink-0 text-right font-medium tabular-nums sm:w-28"
                            >{{ formatMoney(row.totalCents) }}</span
                        >
                        <span class="hidden w-24 shrink-0 justify-end sm:flex">
                            <StatusBadge
                                :tone="billStatuses[row.status].tone"
                                :label="billStatuses[row.status].label"
                            />
                        </span>
                    </button>
                    <div
                        v-if="expanded.has(row.key)"
                        class="border-t border-border bg-muted/50"
                    >
                        <ul>
                            <li
                                v-for="transaction in row.transactions"
                                :key="transaction.id"
                                class="flex items-center gap-3 px-6 py-2 text-sm"
                            >
                                <span
                                    class="w-12 shrink-0 text-muted-foreground tabular-nums"
                                    >{{
                                        formatShortDate(transaction.postedOn)
                                    }}</span
                                >
                                <span class="min-w-0 flex-1 truncate">{{
                                    transaction.description
                                }}</span>
                                <span
                                    v-if="transaction.installment"
                                    class="inline-flex h-6 shrink-0 items-center rounded-md border border-border px-2 text-xs font-medium tabular-nums"
                                    >{{ transaction.installment }}</span
                                >
                                <span
                                    class="shrink-0 text-right tabular-nums sm:w-28"
                                    >{{
                                        formatMoney(transaction.amountCents)
                                    }}</span
                                >
                                <span class="hidden w-24 shrink-0 sm:block" />
                            </li>
                        </ul>
                        <div class="px-6 pt-1 pb-3">
                            <Link
                                :href="
                                    statementImportUrl(
                                        month,
                                        row.paymentSourceId,
                                    )
                                "
                                class="inline-flex items-center gap-1.5 text-sm font-medium text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                            >
                                <Tags class="size-4" aria-hidden="true" />
                                Corrigir a categorização na importação
                            </Link>
                        </div>
                    </div>
                </li>
            </ul>
        </CollapsibleContent>
    </Collapsible>
</template>
