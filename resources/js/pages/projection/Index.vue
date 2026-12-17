<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ChevronDown, TrendingUp } from '@lucide/vue';
import { computed, ref } from 'vue';
import IconTile from '@/components/IconTile.vue';
import StatusBadge from '@/components/months/StatusBadge.vue';
import ProjectionChart from '@/components/projection/ProjectionChart.vue';
import ProjectionTable from '@/components/projection/ProjectionTable.vue';
import ShortfallAlert from '@/components/projection/ShortfallAlert.vue';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { formatMonthTitle } from '@/lib/dates';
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

const endingByMonth = computed(() =>
    [...new Set(props.endingInstallments.map((plan) => plan.lastMonth))]
        .sort()
        .map((month) => {
            const plans = endingIn(month);

            return {
                month,
                plans,
                totalCents: plans.reduce((sum, plan) => sum + plan.cents, 0),
            };
        }),
);

const monthNote = (month: ProjectionMonthData) => {
    const ending = endingIn(month.month);

    if (ending.length > 0) {
        return `Termina ${ending.map((plan) => `${plan.name} (${plan.installment})`).join(', ')}`;
    }

    return month.isOpen ? 'Mês já aberto: valores reais' : '';
};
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

        <ShortfallAlert :months="months" />

        <ProjectionChart :months="months" />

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
            <Collapsible
                v-for="(group, index) in endingByMonth"
                :key="group.month"
                v-slot="{ open }"
                :default-open="index === 0"
                class="border-t border-border"
            >
                <h3>
                    <CollapsibleTrigger
                        class="flex w-full items-center justify-between gap-4 px-6 py-4 text-left focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
                    >
                        <span class="flex min-w-0 items-center gap-3">
                            <ChevronDown
                                :class="
                                    cn(
                                        'size-4 shrink-0 text-muted-foreground transition-transform',
                                        !open && '-rotate-90',
                                    )
                                "
                                aria-hidden="true"
                            />
                            <span class="font-medium">{{
                                formatMonthTitle(group.month)
                            }}</span>
                            <span class="text-sm text-muted-foreground">{{
                                plural(
                                    group.plans.length,
                                    'parcela',
                                    'parcelas',
                                )
                            }}</span>
                        </span>
                        <span class="font-semibold text-positive tabular-nums"
                            >+ {{ formatMoney(group.totalCents) }}</span
                        >
                    </CollapsibleTrigger>
                </h3>
                <CollapsibleContent>
                    <ul
                        class="grid gap-x-12 gap-y-4 px-6 pb-5 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <li
                            v-for="plan in group.plans"
                            :key="plan.id"
                            class="flex justify-between gap-4"
                        >
                            <div class="min-w-0">
                                <div class="truncate font-medium">
                                    {{ plan.name }}
                                </div>
                                <div class="text-sm text-muted-foreground">
                                    Parcela {{ plan.installment }}
                                </div>
                            </div>
                            <span class="font-medium text-positive tabular-nums"
                                >+ {{ formatMoney(plan.cents) }}</span
                            >
                        </li>
                    </ul>
                </CollapsibleContent>
            </Collapsible>
        </section>

        <ProjectionTable
            :current-month="currentMonth"
            :months="months"
            :incomes="incomes"
            :expense-groups="expenseGroups"
            :history-months-count="historyMonthsCount"
            :show-details="showDetails"
        />

        <p class="text-sm text-muted-foreground">
            Gastos de terceiros (reembolsados) ficam fora da projeção.
        </p>
    </div>
</template>
