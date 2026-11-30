<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import ExpensiveItemsCard from '@/components/charts/ExpensiveItemsCard.vue';
import SavingsCard from '@/components/charts/SavingsCard.vue';
import SpendingComparisonCard from '@/components/charts/SpendingComparisonCard.vue';
import SpendingCurveCard from '@/components/charts/SpendingCurveCard.vue';
import type {
    ExpensiveItemData,
    SavingsData,
    SpendingComparisonData,
    SpendingMonthData,
    SpendingSeriesData,
} from '@/types/generated';

const props = defineProps<{
    months: SpendingMonthData[];
    series: SpendingSeriesData[];
    comparison: SpendingComparisonData | null;
    expensiveItems: ExpensiveItemData[];
    savings: SavingsData | null;
}>();

const latestMonth = computed(() => props.months.at(-1)?.month);
</script>

<template>
    <Head title="Gráficos" />

    <div class="flex flex-col gap-3 sm:gap-4">
        <div class="pb-2">
            <p
                class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
            >
                Análise · últimos {{ months.length }} meses
            </p>
            <h1 class="mt-1 text-3xl font-semibold tracking-tight">Gráficos</h1>
            <p class="mt-2 max-w-2xl text-muted-foreground">
                Para onde o dinheiro está indo e o que mudou desde o mês
                passado.
            </p>
        </div>

        <SpendingCurveCard :months="months" :series="series" />

        <div v-if="latestMonth" class="grid gap-3 sm:gap-4 lg:grid-cols-3">
            <SpendingComparisonCard
                :comparison="comparison"
                class="lg:col-span-2"
            />
            <ExpensiveItemsCard :month="latestMonth" :items="expensiveItems" />
        </div>

        <SavingsCard v-if="latestMonth" :savings="savings" />
    </div>
</template>
