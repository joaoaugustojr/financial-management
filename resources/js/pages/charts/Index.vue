<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import SpendingCurveCard from '@/components/charts/SpendingCurveCard.vue';
import type { SpendingMonthData, SpendingSeriesData } from '@/types/generated';

defineProps<{
    months: SpendingMonthData[];
    series: SpendingSeriesData[];
}>();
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
                Para onde o dinheiro está indo, mês a mês.
            </p>
        </div>

        <SpendingCurveCard :months="months" :series="series" />
    </div>
</template>
