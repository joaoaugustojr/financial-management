<script setup lang="ts">
import { computed } from 'vue';
import StatusBadge from '@/components/months/StatusBadge.vue';
import { monthName } from '@/lib/dates';
import { formatMoney } from '@/lib/money';
import { cn } from '@/lib/utils';
import type {
    SavingsData,
    SpendingComparisonData,
    SpendingMonthData,
    TopCategoryData,
} from '@/types/generated';

const props = defineProps<{
    month: string;
    months: SpendingMonthData[];
    topCategory: TopCategoryData | null;
    comparison: SpendingComparisonData | null;
    savings: SavingsData | null;
}>();

const percent = new Intl.NumberFormat('pt-BR', {
    style: 'percent',
    maximumFractionDigits: 1,
});

const current = computed(() =>
    props.months.find((month) => month.month === props.month),
);

const previous = computed(() =>
    props.months.find(
        (month) => month.month === props.comparison?.previousMonth,
    ),
);

const change = computed(() => {
    if (
        !current.value ||
        !previous.value ||
        previous.value.expensesCents === 0
    ) {
        return null;
    }

    const ratio =
        current.value.expensesCents / previous.value.expensesCents - 1;

    return {
        label: `${ratio > 0 ? '▲' : '▼'} ${percent.format(Math.abs(ratio))}`,
        tone: ratio > 0 ? ('negative' as const) : ('positive' as const),
    };
});

const average = computed(() =>
    Math.round(
        props.months.reduce((sum, month) => sum + month.expensesCents, 0) /
            Math.max(1, props.months.length),
    ),
);

const topCategoryShare = computed(() => {
    const total =
        current.value?.seriesCents.reduce((sum, cents) => sum + cents, 0) ?? 0;

    return props.topCategory && total > 0
        ? percent.format(props.topCategory.cents / total)
        : null;
});

const possibleSavings = computed(() =>
    props.savings?.items.reduce(
        (sum, item) => sum + item.currentCents - item.averageCents,
        0,
    ),
);

const cardClass =
    'flex flex-col gap-2 rounded-xl border border-border bg-card p-6 shadow-sm';
const labelClass = 'text-sm font-medium text-muted-foreground';
const valueClass = 'text-2xl font-semibold tracking-tight tabular-nums';
const footClass =
    'flex flex-wrap items-center gap-2 text-sm text-muted-foreground';
</script>

<template>
    <section
        v-if="current"
        class="grid gap-3 sm:grid-cols-2 sm:gap-4 xl:grid-cols-4"
        aria-label="Destaques"
    >
        <div :class="cardClass">
            <span :class="labelClass"
                >Gasto em {{ monthName(current.month) }}</span
            >
            <span :class="valueClass">{{
                formatMoney(current.expensesCents)
            }}</span>
            <span :class="footClass">
                <template v-if="change && previous">
                    <StatusBadge :tone="change.tone" :label="change.label" />
                    vs {{ monthName(previous.month) }}
                </template>
                <template v-else>sem o mês anterior aberto</template>
            </span>
        </div>
        <div :class="cardClass">
            <span :class="labelClass">
                Média de {{ months.length }}
                {{ months.length === 1 ? 'mês' : 'meses' }}
            </span>
            <span :class="valueClass">{{ formatMoney(average) }}</span>
            <span :class="footClass">por mês</span>
        </div>
        <div :class="cardClass">
            <span :class="labelClass">Maior categoria</span>
            <span :class="cn(valueClass, 'truncate')">{{
                topCategory?.name ?? '—'
            }}</span>
            <span :class="footClass">
                <template v-if="topCategoryShare">
                    {{ topCategoryShare }} dos gastos de
                    {{ monthName(current.month) }}
                </template>
                <template v-else>sem gastos no mês</template>
            </span>
        </div>
        <div :class="cardClass">
            <span :class="labelClass">Economia possível</span>
            <span
                :class="
                    cn(
                        valueClass,
                        possibleSavings !== undefined && 'text-positive',
                    )
                "
                >{{
                    possibleSavings === undefined
                        ? '—'
                        : formatMoney(possibleSavings)
                }}</span
            >
            <span :class="footClass">
                <template v-if="savings">
                    voltando à média de {{ savings.historyMonthsCount }}
                    {{ savings.historyMonthsCount === 1 ? 'mês' : 'meses' }}
                </template>
                <template v-else>abra mais um mês para comparar</template>
            </span>
        </div>
    </section>
</template>
