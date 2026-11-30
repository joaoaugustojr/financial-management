<script setup lang="ts">
import { ChartColumn } from '@lucide/vue';
import {
    VisAxis,
    VisCrosshair,
    VisLine,
    VisScatter,
    VisStackedBar,
    VisTooltip,
    VisXYContainer,
} from '@unovis/vue';
import { computed } from 'vue';
import { ChartContainer } from '@/components/ui/chart';
import type { MonthPoint, TooltipContent } from '@/lib/charts';
import {
    monthAxis,
    monthPoints,
    moneyAxis,
    tooltipTemplate,
} from '@/lib/charts';
import { formatMonthTitle } from '@/lib/dates';
import { formatSignedMoney } from '@/lib/money';
import type { ProjectionMonthData } from '@/types/generated';

type Point = MonthPoint<ProjectionMonthData>;

const props = defineProps<{
    months: ProjectionMonthData[];
}>();

const positiveColor = 'var(--positive)';
const negativeColor = 'var(--negative)';
const accumulatedColor = 'var(--chart-1)';

const points = computed(() => monthPoints(props.months));
const xAxis = computed(() => monthAxis(points.value));

const barColor = (point: Point) =>
    point.balanceCents >= 0 ? positiveColor : negativeColor;

const lastAccumulatedLabel = (point: Point) =>
    point.index === points.value.length - 1
        ? formatSignedMoney(point.accumulatedCents)
        : '';

const lastLabelPosition = computed(() => {
    const [previous, last] = points.value.slice(-2);

    return previous && last && last.accumulatedCents < previous.accumulatedCents
        ? 'bottom'
        : 'top';
});

const template = tooltipTemplate((point: Point): TooltipContent => ({
    title: formatMonthTitle(point.month),
    lines: [
        {
            label: 'Receitas',
            cents: point.incomeCents,
            color: 'var(--muted-foreground)',
        },
        {
            label: 'Despesas',
            cents: point.expensesCents,
            color: 'var(--muted-foreground)',
        },
        {
            label: 'Acumulado',
            cents: point.accumulatedCents,
            color: accumulatedColor,
            signed: true,
        },
    ],
    total: {
        label: 'Saldo do mês',
        cents: point.balanceCents,
        tone: point.balanceCents >= 0 ? 'positive' : 'negative',
    },
}));
</script>

<template>
    <section class="rounded-xl border border-border bg-card shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4 p-6 pb-0">
            <div>
                <h2 class="flex items-center gap-2 font-semibold">
                    <ChartColumn
                        class="size-4 text-muted-foreground"
                        aria-hidden="true"
                    />
                    Saldo previsto
                </h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    O que sobra ou falta em cada mês e o acumulado; os valores
                    estão na tabela mês a mês
                </p>
            </div>
            <div class="flex flex-wrap gap-4 text-sm text-muted-foreground">
                <span class="flex items-center gap-2">
                    <span class="size-2.5 rounded-xs bg-positive" />
                    Sobra
                </span>
                <span class="flex items-center gap-2">
                    <span class="size-2.5 rounded-xs bg-negative" />
                    Falta
                </span>
                <span class="flex items-center gap-2">
                    <span
                        class="h-1 w-4 rounded-full"
                        :style="{ backgroundColor: accumulatedColor }"
                    />
                    Acumulado
                </span>
            </div>
        </div>

        <div class="p-6">
            <ChartContainer
                cursor
                class="aspect-auto h-64"
                role="img"
                aria-label="Saldo previsto de cada mês e saldo acumulado"
            >
                <VisXYContainer
                    :data="points"
                    :padding="{ top: 24 }"
                    :x-domain="[-0.5, points.length - 0.5]"
                >
                    <VisStackedBar
                        :x="(point: Point) => point.index"
                        :y="(point: Point) => point.balanceCents"
                        :color="barColor"
                        :bar-padding="0.4"
                        :rounded-corners="4"
                    />
                    <VisLine
                        :x="(point: Point) => point.index"
                        :y="(point: Point) => point.accumulatedCents"
                        :color="accumulatedColor"
                        curve-type="linear"
                        :line-width="2"
                    />
                    <VisScatter
                        :x="(point: Point) => point.index"
                        :y="(point: Point) => point.accumulatedCents"
                        :color="accumulatedColor"
                        :size="9"
                        stroke-color="var(--card)"
                        :stroke-width="2"
                        :label="lastAccumulatedLabel"
                        :label-position="lastLabelPosition"
                        label-color="var(--foreground)"
                    />
                    <VisAxis v-bind="xAxis" />
                    <VisAxis v-bind="moneyAxis" />
                    <VisTooltip />
                    <VisCrosshair :template="template" color="#0000" />
                </VisXYContainer>
            </ChartContainer>
        </div>
    </section>
</template>
