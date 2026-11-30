<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { AlertCircle, TrendingUp } from '@lucide/vue';
import { computed, ref } from 'vue';
import IconTile from '@/components/IconTile.vue';
import StatusBadge from '@/components/months/StatusBadge.vue';
import ProjectionTable from '@/components/projection/ProjectionTable.vue';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { formatMonthTitle, monthName } from '@/lib/dates';
import { formatMoney, formatSignedMoney } from '@/lib/money';
import { plural } from '@/lib/plural';
import { cn } from '@/lib/utils';
import type {
    EndingInstallmentData,
    ProjectionGroupData,
    ProjectionMonthData,
    ProjectionRowData,
} from '@/types/generated';

const props = defineProps<{
    currentMonth: string;
    months: ProjectionMonthData[];
    incomes: ProjectionRowData[];
    expenseGroups: ProjectionGroupData[];
    endingInstallments: EndingInstallmentData[];
    historyMonthsCount: number;
}>();

const showDetails = ref(true);

const endingIn = (month: string) =>
    props.endingInstallments.filter((plan) => plan.lastMonth === month);

const monthNote = (month: ProjectionMonthData) => {
    const ending = endingIn(month.month);

    if (ending.length > 0) {
        return `Termina ${ending.map((plan) => `${plan.name} (${plan.installment})`).join(', ')}`;
    }

    return month.isOpen ? 'Mês já aberto: valores reais' : '';
};

const shortMonths = computed(() =>
    props.months.filter((month) => month.balanceCents < 0),
);

const worstMonth = computed(() =>
    shortMonths.value.reduce<ProjectionMonthData | null>(
        (worst, month) =>
            worst === null || month.balanceCents < worst.balanceCents
                ? month
                : worst,
        null,
    ),
);

const firstNegativeAccumulated = computed(() =>
    props.months.find((month) => month.accumulatedCents < 0),
);

const listMonths = (months: ProjectionMonthData[]) => {
    const names = months.map((month) => monthName(month.month));

    return names.length === 1
        ? names[0]
        : `${names.slice(0, -1).join(', ')} e ${names[names.length - 1]}`;
};

const capitalize = (text: string) =>
    `${text.charAt(0).toUpperCase()}${text.slice(1)}`;

const historyLabel = computed(() =>
    props.historyMonthsCount === 0
        ? `sem faturas até ${monthName(props.currentMonth)}`
        : `média de ${plural(props.historyMonthsCount, 'mês', 'meses')}`,
);
</script>

<template>
    <Head title="Projeção" />

    <div class="flex flex-col gap-3 sm:gap-4">
        <div class="flex flex-wrap items-end justify-between gap-4 pb-2">
            <div>
                <p
                    class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                >
                    Próximos {{ months.length }} meses
                </p>
                <h1 class="mt-1 text-3xl font-semibold tracking-tight">
                    Projeção
                </h1>
                <p class="mt-2 max-w-2xl text-muted-foreground">
                    Calculada na hora com contas recorrentes, parcelas restantes
                    e a média dos gastos variáveis. Quando um mês é aberto, os
                    valores reais tomam o lugar da projeção.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <Switch id="show-details" v-model="showDetails" />
                <Label for="show-details">Detalhar subcategorias</Label>
            </div>
        </div>

        <section
            class="grid gap-3 sm:grid-cols-3 sm:gap-4 xl:grid-cols-5"
            aria-label="Saldo previsto por mês"
        >
            <div
                v-for="month in months"
                :key="month.month"
                class="flex flex-col gap-3 rounded-xl border border-border bg-card p-6 shadow-sm"
            >
                <span class="text-sm font-medium text-muted-foreground">{{
                    formatMonthTitle(month.month)
                }}</span>
                <span
                    :class="
                        cn(
                            'text-2xl font-semibold tracking-tight tabular-nums',
                            month.balanceCents >= 0
                                ? 'text-positive'
                                : 'text-negative',
                        )
                    "
                    >{{ formatSignedMoney(month.balanceCents) }}</span
                >
                <div class="flex flex-col items-start gap-2">
                    <StatusBadge
                        :tone="
                            month.balanceCents >= 0 ? 'positive' : 'negative'
                        "
                        :label="month.balanceCents >= 0 ? 'Sobra' : 'Falta'"
                    />
                    <span
                        v-if="monthNote(month)"
                        class="text-sm text-muted-foreground"
                        >{{ monthNote(month) }}</span
                    >
                </div>
            </div>
        </section>

        <section
            v-if="worstMonth"
            role="alert"
            class="flex flex-wrap items-center gap-4 rounded-xl border border-negative/35 bg-card px-6 py-4 shadow-sm"
        >
            <h2 class="flex items-center gap-3 font-semibold">
                <IconTile
                    :icon="AlertCircle"
                    class="size-7 bg-negative-soft text-negative"
                />
                Atenção
            </h2>
            <p class="min-w-64 flex-1">
                {{ capitalize(listMonths(shortMonths)) }}
                {{ shortMonths.length === 1 ? 'fica' : 'ficam' }} no vermelho.
                <template v-if="shortMonths.length > 1">
                    O pior é {{ monthName(worstMonth.month) }}, com
                </template>
                <template v-else>Falta</template>
                <strong class="font-semibold text-negative tabular-nums">{{
                    formatSignedMoney(worstMonth.balanceCents)
                }}</strong
                >.
                <template v-if="firstNegativeAccumulated">
                    O acumulado fica negativo em
                    <strong class="font-semibold">{{
                        monthName(firstNegativeAccumulated.month)
                    }}</strong
                    >.
                </template>
                <template v-else>
                    Com o que sobra dos outros meses, o
                    <strong class="font-semibold"
                        >acumulado segue positivo</strong
                    >.
                </template>
            </p>
        </section>

        <section
            v-if="endingInstallments.length > 0"
            class="rounded-xl border border-border bg-card shadow-sm"
        >
            <div class="px-6 py-5">
                <h2 class="flex items-center gap-3 font-semibold">
                    <IconTile
                        :icon="TrendingUp"
                        class="size-7 bg-positive-soft text-positive"
                    />
                    Parcelas que terminam
                </h2>
                <p class="mt-1 ml-10 text-sm text-muted-foreground">
                    Valor liberado por mês a partir do mês seguinte
                </p>
            </div>
            <ul
                class="grid gap-x-12 gap-y-4 border-t border-border px-6 pt-4 pb-5 sm:grid-cols-2 lg:grid-cols-3"
            >
                <li
                    v-for="plan in endingInstallments"
                    :key="plan.id"
                    class="flex justify-between gap-4"
                >
                    <div class="min-w-0">
                        <div class="truncate font-medium">{{ plan.name }}</div>
                        <div class="text-sm text-muted-foreground">
                            Termina em {{ monthName(plan.lastMonth) }} ·
                            {{ plan.installment }}
                        </div>
                    </div>
                    <span class="font-medium text-positive tabular-nums"
                        >+ {{ formatMoney(plan.cents) }}</span
                    >
                </li>
            </ul>
        </section>

        <section class="rounded-xl border border-border bg-card shadow-sm">
            <div
                class="flex flex-wrap items-center justify-between gap-4 px-6 py-5"
            >
                <div>
                    <h2 class="font-semibold">Mês a mês</h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Receitas, despesas por categoria e saldo
                    </p>
                </div>
                <div class="flex flex-wrap gap-4 text-xs text-muted-foreground">
                    <span
                        ><span class="font-medium text-foreground tabular-nums"
                            >Valor</span
                        >
                        certo</span
                    >
                    <span
                        ><span
                            class="border-b border-dashed border-input italic tabular-nums"
                            >≈ Valor</span
                        >
                        estimado · {{ historyLabel }}</span
                    >
                </div>
            </div>
            <ProjectionTable
                :current-month="currentMonth"
                :months="months"
                :incomes="incomes"
                :expense-groups="expenseGroups"
                :show-details="showDetails"
            />
        </section>

        <p class="text-sm text-muted-foreground">
            Gastos de terceiros (reembolsados) ficam fora da projeção.
            <template v-if="historyMonthsCount === 0">
                Sem faturas importadas até {{ monthName(currentMonth) }}, os
                gastos variáveis do cartão ainda não entram.
            </template>
        </p>
    </div>
</template>
