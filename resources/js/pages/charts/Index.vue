<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import ChartsController from '@/actions/App/Http/Controllers/ChartsController';
import ChartsHighlights from '@/components/charts/ChartsHighlights.vue';
import ExpensiveItemsCard from '@/components/charts/ExpensiveItemsCard.vue';
import SavingsCard from '@/components/charts/SavingsCard.vue';
import SpendingComparisonCard from '@/components/charts/SpendingComparisonCard.vue';
import SpendingCurveCard from '@/components/charts/SpendingCurveCard.vue';
import OptionSelect from '@/components/forms/OptionSelect.vue';
import { Label } from '@/components/ui/label';
import { formatMonthTitle } from '@/lib/dates';
import type {
    ExpensiveItemData,
    SavingsData,
    SpendingComparisonData,
    SpendingMonthData,
    SpendingSeriesData,
    TopCategoryData,
} from '@/types/generated';

const props = defineProps<{
    periods: number[];
    period: number;
    month: string | null;
    openedMonths: string[];
    topCategory: TopCategoryData | null;
    months: SpendingMonthData[];
    series: SpendingSeriesData[];
    comparison: SpendingComparisonData | null;
    expensiveItems: ExpensiveItemData[];
    savings: SavingsData | null;
}>();

const periodOptions = computed(() =>
    props.periods.map((months) => ({
        value: String(months),
        label: `Últimos ${months} meses`,
    })),
);

const monthOptions = computed(() =>
    props.openedMonths.map((month) => ({
        value: month,
        label: formatMonthTitle(month),
    })),
);

const show = (query: { period: string | null; month: string | null }) =>
    router.visit(ChartsController.index({ query }), { preserveScroll: true });

const selectedPeriod = computed({
    get: () => String(props.period),
    set: (period: string | null) => show({ period, month: props.month }),
});

const selectedMonth = computed({
    get: () => props.month,
    set: (month: string | null) =>
        show({ period: String(props.period), month }),
});
</script>

<template>
    <Head title="Gráficos" />

    <div class="flex flex-col gap-3 sm:gap-4">
        <div class="flex flex-wrap items-end justify-between gap-4 pb-2">
            <div>
                <p
                    class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                >
                    Análise · últimos {{ period }} meses
                </p>
                <h1 class="mt-1 text-3xl font-semibold tracking-tight">
                    Gráficos
                </h1>
                <p class="mt-2 max-w-2xl text-muted-foreground">
                    Para onde o dinheiro está indo, o que mudou desde o mês
                    passado e onde dá para economizar.
                </p>
            </div>
            <div v-if="month" class="flex flex-wrap gap-2">
                <div class="w-44">
                    <Label for="charts-period" class="sr-only">Período</Label>
                    <OptionSelect
                        id="charts-period"
                        v-model="selectedPeriod"
                        :options="periodOptions"
                    />
                </div>
                <div class="w-40">
                    <Label for="charts-month" class="sr-only">Mês</Label>
                    <OptionSelect
                        id="charts-month"
                        v-model="selectedMonth"
                        :options="monthOptions"
                    />
                </div>
            </div>
        </div>

        <ChartsHighlights
            v-if="month"
            :month="month"
            :months="months"
            :top-category="topCategory"
            :comparison="comparison"
            :savings="savings"
        />

        <SpendingCurveCard :months="months" :series="series" />

        <div v-if="month" class="grid gap-3 sm:gap-4 lg:grid-cols-3">
            <SpendingComparisonCard
                :month="month"
                :comparison="comparison"
                class="lg:col-span-2"
            />
            <ExpensiveItemsCard :month="month" :items="expensiveItems" />
        </div>

        <SavingsCard v-if="month" :month="month" :savings="savings" />
    </div>
</template>
