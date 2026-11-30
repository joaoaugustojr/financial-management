<script setup lang="ts">
import { AlertCircle } from '@lucide/vue';
import { computed } from 'vue';
import IconTile from '@/components/IconTile.vue';
import { monthName } from '@/lib/dates';
import { formatSignedMoney } from '@/lib/money';
import type { ProjectionMonthData } from '@/types/generated';

const props = defineProps<{ months: ProjectionMonthData[] }>();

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

const shortMonthNames = computed(() => {
    const names = shortMonths.value.map((month) => monthName(month.month));
    const list =
        names.length === 1
            ? names[0]
            : `${names.slice(0, -1).join(', ')} e ${names[names.length - 1]}`;

    return `${list.charAt(0).toUpperCase()}${list.slice(1)}`;
});
</script>

<template>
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
            {{ shortMonthNames }}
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
                <strong class="font-semibold">acumulado segue positivo</strong>.
            </template>
        </p>
    </section>
</template>
