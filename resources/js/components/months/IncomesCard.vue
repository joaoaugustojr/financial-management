<script setup lang="ts">
import { ArrowDownCircle, Plus } from '@lucide/vue';
import StatusBadge from '@/components/months/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { formatDay } from '@/lib/dates';
import { formatMoney } from '@/lib/money';
import type { IncomeData } from '@/types/generated';

defineProps<{ incomes: IncomeData[] }>();
defineEmits<{ add: []; edit: [id: number] }>();

const meta = (income: IncomeData) => {
    const kind = income.isRecurring ? 'Recorrente' : 'Avulsa';

    if (income.receivedOn) {
        const expected =
            income.receivedCents !== income.expectedCents
                ? ` · previsto ${formatMoney(income.expectedCents)}`
                : '';

        return `${kind} · recebida em ${formatDay(income.receivedOn)}${expected}`;
    }

    return income.expectedOn
        ? `${kind} · prevista para ${formatDay(income.expectedOn)}`
        : kind;
};
</script>

<template>
    <section class="rounded-xl border border-border bg-card shadow-sm">
        <div class="flex items-center justify-between gap-4 px-6 py-4">
            <h2
                class="flex items-center gap-2 text-base font-semibold tracking-tight"
            >
                <span
                    class="flex size-8 items-center justify-center rounded-lg bg-positive-soft text-positive"
                >
                    <ArrowDownCircle class="size-4" aria-hidden="true" />
                </span>
                Receitas
            </h2>
            <Button variant="ghost" size="sm" @click="$emit('add')">
                <Plus />
                Adicionar
            </Button>
        </div>
        <ul class="border-t border-border">
            <li
                v-for="income in incomes"
                :key="income.id"
                class="border-b border-border last:border-b-0 hover:bg-muted"
            >
                <button
                    type="button"
                    class="flex w-full items-start justify-between gap-4 px-6 py-3 text-left focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
                    :aria-label="`Abrir ${income.name}`"
                    @click="$emit('edit', income.id)"
                >
                    <span class="min-w-0">
                        <span class="block truncate font-medium">{{
                            income.name
                        }}</span>
                        <span class="block text-sm text-muted-foreground">{{
                            meta(income)
                        }}</span>
                    </span>
                    <span class="flex shrink-0 flex-col items-end gap-1">
                        <span class="font-medium tabular-nums">{{
                            formatMoney(
                                income.receivedCents ?? income.expectedCents,
                            )
                        }}</span>
                        <StatusBadge
                            :status="income.receivedOn ? 'paid' : 'pending'"
                            :label="income.receivedOn ? 'Recebida' : 'Prevista'"
                        />
                    </span>
                </button>
            </li>
            <li
                v-if="incomes.length === 0"
                class="px-6 py-8 text-center text-sm text-muted-foreground"
            >
                Nenhuma receita neste mês.
            </li>
        </ul>
    </section>
</template>
