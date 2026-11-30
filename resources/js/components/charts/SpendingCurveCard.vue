<script setup lang="ts">
import { ChartLine, Table2 } from '@lucide/vue';
import {
    VisAxis,
    VisCrosshair,
    VisLine,
    VisScatter,
    VisStackedBar,
    VisTooltip,
    VisXYContainer,
} from '@unovis/vue';
import { computed, h, ref, render } from 'vue';
import SpendingTooltip from '@/components/charts/SpendingTooltip.vue';
import type {
    SpendingPoint as Point,
    TooltipContent,
} from '@/components/charts/SpendingTooltip.vue';
import { Button } from '@/components/ui/button';
import { ChartContainer } from '@/components/ui/chart';
import type { ChartConfig } from '@/components/ui/chart';
import { formatMonthTitle, monthName } from '@/lib/dates';
import { formatMoney, formatSignedMoney } from '@/lib/money';
import { cn } from '@/lib/utils';
import type { SpendingMonthData, SpendingSeriesData } from '@/types/generated';

const props = defineProps<{
    months: SpendingMonthData[];
    series: SpendingSeriesData[];
}>();

const view = ref<'total' | 'categories'>('total');
const showTable = ref(false);

const views = [
    { value: 'total', label: 'Total' },
    { value: 'categories', label: 'Por categoria' },
] as const;

const seriesColors = [1, 2, 3, 4, 5].map((n) => `var(--chart-${n})`);
const expenseColor = 'var(--chart-1)';
const incomeColor = 'var(--muted-foreground)';

const points = computed<Point[]>(() =>
    props.months.map((month, index) => ({ ...month, index })),
);

const balance = (month: SpendingMonthData) =>
    month.incomeCents - month.expensesCents;

const categoriesTotal = (month: SpendingMonthData) =>
    month.seriesCents.reduce((sum, cents) => sum + cents, 0);

const highlighted = computed(() => {
    const last = points.value.at(-1);
    const highest = points.value.reduce<Point | undefined>(
        (max, point) =>
            max === undefined || point.expensesCents > max.expensesCents
                ? point
                : max,
        undefined,
    );

    return [highest?.month, last?.month];
});

const pointLabel = (point: Point) =>
    highlighted.value.includes(point.month)
        ? formatMoney(point.expensesCents)
        : '';

const totalConfig: ChartConfig = {
    expensesCents: { label: 'Despesas', color: expenseColor },
    incomeCents: { label: 'Receitas', color: incomeColor },
};

const categoriesConfig = computed<ChartConfig>(() =>
    Object.fromEntries(
        props.series.map((item, index) => [
            item.key,
            { label: item.name, color: seriesColors[index] },
        ]),
    ),
);

const totalTooltip = (point: Point): TooltipContent => ({
    title: formatMonthTitle(point.month),
    lines: [
        { label: 'Despesas', cents: point.expensesCents, color: expenseColor },
        {
            label: 'Receitas',
            cents: point.incomeCents,
            color: incomeColor,
            dashed: true,
        },
    ],
    total: {
        label: 'Saldo',
        cents: balance(point),
        tone: balance(point) >= 0 ? 'positive' : 'negative',
    },
});

const categoriesTooltip = (point: Point): TooltipContent => ({
    title: formatMonthTitle(point.month),
    lines: props.series.map((item, index) => ({
        label: item.name,
        cents: point.seriesCents[index],
        color: seriesColors[index],
    })),
    total: { label: 'Total', cents: categoriesTotal(point) },
});

const tooltip =
    (content: (point: Point) => TooltipContent) => (point: Point) => {
        const element = document.createElement('div');
        render(h(SpendingTooltip, { payload: point, content }), element);

        return element.innerHTML;
    };

const totalTemplate = tooltip(totalTooltip);
const categoriesTemplate = tooltip(categoriesTooltip);

const monthTick = (tick: number | Date) => {
    const point = points.value[Number(tick)];

    return point ? capitalize(monthName(point.month).slice(0, 3)) : '';
};

const compactMoney = new Intl.NumberFormat('pt-BR', {
    notation: 'compact',
    maximumFractionDigits: 1,
});

const moneyTick = (tick: number | Date) =>
    Number(tick) === 0 ? '0' : compactMoney.format(Number(tick) / 100);

const capitalize = (text: string) =>
    `${text.charAt(0).toUpperCase()}${text.slice(1)}`;

const hasSplitInvoices = computed(() =>
    props.months.some(
        (month) => categoriesTotal(month) !== month.expensesCents,
    ),
);

const tickValues = computed(() => points.value.map((point) => point.index));
</script>

<template>
    <section class="rounded-xl border border-border bg-card shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4 p-6 pb-0">
            <div>
                <h2 class="flex items-center gap-2 font-semibold">
                    <ChartLine
                        class="size-4 text-muted-foreground"
                        aria-hidden="true"
                    />
                    Curva de gastos
                </h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Despesas de cada mês de pagamento, sem gastos de terceiros
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <div
                    role="radiogroup"
                    aria-label="Visão"
                    class="inline-flex h-9 items-center gap-0.5 rounded-lg bg-muted p-0.5"
                >
                    <button
                        v-for="option in views"
                        :key="option.value"
                        type="button"
                        role="radio"
                        :aria-checked="view === option.value"
                        :class="
                            cn(
                                'flex h-8 items-center rounded-md px-2.5 text-sm font-medium transition-colors',
                                view === option.value
                                    ? 'bg-card text-foreground shadow-sm'
                                    : 'text-muted-foreground hover:text-foreground',
                            )
                        "
                        @click="view = option.value"
                    >
                        {{ option.label }}
                    </button>
                </div>
                <Button
                    variant="outline"
                    size="sm"
                    :aria-pressed="showTable"
                    @click="showTable = !showTable"
                >
                    <component
                        :is="showTable ? ChartLine : Table2"
                        aria-hidden="true"
                    />
                    {{ showTable ? 'Ver gráfico' : 'Ver tabela' }}
                </Button>
            </div>
        </div>

        <div class="p-6">
            <p
                v-if="months.length === 0"
                class="py-12 text-center text-muted-foreground"
            >
                Abra um mês para começar a curva de gastos.
            </p>

            <template v-else-if="!showTable && view === 'total'">
                <div
                    class="mb-3 flex flex-wrap gap-4 text-sm text-muted-foreground"
                >
                    <span class="flex items-center gap-2">
                        <span
                            class="h-1 w-4 rounded-full"
                            :style="{ backgroundColor: expenseColor }"
                        />
                        Despesas
                    </span>
                    <span class="flex items-center gap-2">
                        <span
                            class="w-4 border-t-2 border-dashed"
                            :style="{ borderColor: incomeColor }"
                        />
                        Receitas
                    </span>
                </div>
                <ChartContainer
                    :config="totalConfig"
                    cursor
                    class="aspect-auto h-72"
                    role="img"
                    aria-label="Despesas e receitas por mês"
                >
                    <VisXYContainer
                        :data="points"
                        :padding="{ top: 24 }"
                        :bleed="{ top: 0, right: 48, bottom: 0, left: 12 }"
                        :y-domain="[0, undefined]"
                    >
                        <VisLine
                            :x="(point: Point) => point.index"
                            :y="(point: Point) => point.incomeCents"
                            :color="incomeColor"
                            curve-type="linear"
                            :line-dash-array="[5, 5]"
                        />
                        <VisLine
                            :x="(point: Point) => point.index"
                            :y="(point: Point) => point.expensesCents"
                            :color="expenseColor"
                            curve-type="linear"
                            :line-width="2"
                        />
                        <VisScatter
                            :x="(point: Point) => point.index"
                            :y="(point: Point) => point.expensesCents"
                            :color="expenseColor"
                            :size="9"
                            stroke-color="var(--card)"
                            :stroke-width="2"
                            :label="pointLabel"
                            label-position="top"
                            label-color="var(--foreground)"
                        />
                        <VisAxis
                            type="x"
                            :tick-values="tickValues"
                            :tick-format="monthTick"
                            :tick-line="false"
                            :domain-line="false"
                            :grid-line="false"
                        />
                        <VisAxis
                            type="y"
                            :num-ticks="4"
                            :tick-format="moneyTick"
                            :tick-line="false"
                            :domain-line="false"
                        />
                        <VisTooltip />
                        <VisCrosshair
                            :template="totalTemplate"
                            :color="[expenseColor, incomeColor]"
                        />
                    </VisXYContainer>
                </ChartContainer>
            </template>

            <template v-else-if="!showTable">
                <div
                    class="mb-3 flex flex-wrap gap-4 text-sm text-muted-foreground"
                >
                    <span
                        v-for="(item, index) in series"
                        :key="item.key"
                        class="flex items-center gap-2"
                    >
                        <span
                            class="size-2.5 rounded-xs"
                            :style="{ backgroundColor: seriesColors[index] }"
                        />
                        {{ item.name }}
                    </span>
                </div>
                <ChartContainer
                    :config="categoriesConfig"
                    class="aspect-auto h-72"
                    role="img"
                    aria-label="Despesas por categoria em cada mês"
                >
                    <VisXYContainer
                        :data="points"
                        :padding="{ top: 8 }"
                        :y-domain="[0, undefined]"
                    >
                        <VisStackedBar
                            :x="(point: Point) => point.index"
                            :y="
                                series.map(
                                    (_, index) => (point: Point) =>
                                        point.seriesCents[index],
                                )
                            "
                            :color="
                                (_: Point, index: number) => seriesColors[index]
                            "
                            :bar-padding="0.3"
                            :rounded-corners="4"
                        />
                        <VisAxis
                            type="x"
                            :tick-values="tickValues"
                            :tick-format="monthTick"
                            :tick-line="false"
                            :domain-line="false"
                            :grid-line="false"
                        />
                        <VisAxis
                            type="y"
                            :num-ticks="4"
                            :tick-format="moneyTick"
                            :tick-line="false"
                            :domain-line="false"
                        />
                        <VisTooltip />
                        <VisCrosshair
                            :template="categoriesTemplate"
                            color="#0000"
                        />
                    </VisXYContainer>
                </ChartContainer>
            </template>

            <div v-else class="overflow-x-auto rounded-lg border border-border">
                <table class="w-full text-sm">
                    <thead class="bg-muted text-muted-foreground">
                        <tr class="h-10">
                            <th scope="col" class="px-4 text-left font-medium">
                                Mês
                            </th>
                            <template v-if="view === 'total'">
                                <th
                                    scope="col"
                                    class="px-4 text-right font-medium"
                                >
                                    Despesas
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 text-right font-medium"
                                >
                                    Receitas
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 text-right font-medium"
                                >
                                    Saldo
                                </th>
                            </template>
                            <template v-else>
                                <th
                                    v-for="item in series"
                                    :key="item.key"
                                    scope="col"
                                    class="px-4 text-right font-medium whitespace-nowrap"
                                >
                                    {{ item.name }}
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 text-right font-medium"
                                >
                                    Total
                                </th>
                            </template>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="month in months"
                            :key="month.month"
                            class="h-11 border-t border-border"
                        >
                            <th
                                scope="row"
                                class="px-4 text-left font-normal whitespace-nowrap"
                            >
                                {{ formatMonthTitle(month.month) }}
                            </th>
                            <template v-if="view === 'total'">
                                <td class="px-4 text-right tabular-nums">
                                    {{ formatMoney(month.expensesCents) }}
                                </td>
                                <td class="px-4 text-right tabular-nums">
                                    {{ formatMoney(month.incomeCents) }}
                                </td>
                                <td
                                    :class="
                                        cn(
                                            'px-4 text-right font-medium tabular-nums',
                                            balance(month) >= 0
                                                ? 'text-positive'
                                                : 'text-negative',
                                        )
                                    "
                                >
                                    {{ formatSignedMoney(balance(month)) }}
                                </td>
                            </template>
                            <template v-else>
                                <td
                                    v-for="(cents, index) in month.seriesCents"
                                    :key="series[index].key"
                                    class="px-4 text-right whitespace-nowrap tabular-nums"
                                >
                                    {{ formatMoney(cents) }}
                                </td>
                                <td
                                    class="px-4 text-right font-medium whitespace-nowrap tabular-nums"
                                >
                                    {{ formatMoney(categoriesTotal(month)) }}
                                </td>
                            </template>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p
                v-if="view === 'categories' && hasSplitInvoices"
                class="mt-3 text-sm text-muted-foreground"
            >
                Por categoria, a fatura parcelada entra inteira, como nos blocos
                do mês; o total desconta o que ficou para os próximos meses.
            </p>
        </div>
    </section>
</template>
