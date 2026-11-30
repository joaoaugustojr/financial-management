<script setup lang="ts">
import { ArrowDownCircle, CalendarClock, CircleDashed } from '@lucide/vue';
import { computed } from 'vue';
import IconTile from '@/components/IconTile.vue';
import { categoryIcon } from '@/lib/categoryIcons';
import { formatMonthTitle, monthName } from '@/lib/dates';
import { formatMoney, formatSignedMoney } from '@/lib/money';
import { cn } from '@/lib/utils';
import type {
    ProjectionCellData,
    ProjectionGroupData,
    ProjectionMonthData,
    ProjectionRowData,
} from '@/types/generated';

const props = defineProps<{
    currentMonth: string;
    months: ProjectionMonthData[];
    incomes: ProjectionRowData[];
    expenseGroups: ProjectionGroupData[];
    showDetails: boolean;
}>();

const incomeTotals = computed(() => props.months.map((m) => m.incomeCents));

const rowName = (row: ProjectionRowData) =>
    row.personName ? `${row.name} · para ${row.personName}` : row.name;

const money = (cents: number) =>
    cents < 0 ? formatSignedMoney(cents) : formatMoney(cents);

const cellText = (cell: ProjectionCellData) =>
    cell.cents === 0
        ? '—'
        : `${cell.isEstimated ? '≈ ' : ''}${money(cell.cents)}`;

const cellClass = (cell: ProjectionCellData) =>
    cell.cents === 0
        ? 'text-muted-foreground'
        : cell.isEstimated &&
          'border-b border-dashed border-input text-muted-foreground italic';

const totalText = (cents: number) => (cents === 0 ? '—' : money(cents));

const detailRows = (group: ProjectionGroupData) =>
    group.rows.length === 1 && group.rows[0].name === group.name
        ? []
        : group.rows;

const isUncategorized = (group: ProjectionGroupData) =>
    group.key === 'uncategorized';

const groupIcon = (group: ProjectionGroupData) => {
    if (group.icon) {
        return categoryIcon(group.icon);
    }

    return isUncategorized(group) ? CircleDashed : CalendarClock;
};
</script>

<template>
    <div class="overflow-x-auto">
        <table class="w-full min-w-4xl text-sm">
            <caption class="sr-only">
                Projeção mês a mês
            </caption>
            <thead>
                <tr
                    class="h-10 bg-muted/55 text-left font-medium text-muted-foreground"
                >
                    <th scope="col" class="w-1/4 px-6 font-medium">
                        Categoria
                    </th>
                    <th
                        v-for="m in months"
                        :key="m.month"
                        scope="col"
                        class="px-3 text-right font-medium last:pr-6"
                    >
                        {{ formatMonthTitle(m.month) }}
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr
                    class="h-13 border-t border-border bg-muted/40 font-semibold"
                >
                    <th scope="row" class="px-6 text-left">
                        <span class="flex items-center gap-3">
                            <IconTile
                                :icon="ArrowDownCircle"
                                class="size-7 bg-positive-soft text-positive"
                            />
                            Receitas
                        </span>
                    </th>
                    <td
                        v-for="(cents, index) in incomeTotals"
                        :key="index"
                        class="px-3 text-right tabular-nums last:pr-6"
                    >
                        {{ totalText(cents) }}
                    </td>
                </tr>
                <template v-if="showDetails">
                    <tr
                        v-for="row in incomes"
                        :key="row.key"
                        class="h-11 border-t border-border"
                    >
                        <th
                            scope="row"
                            class="py-2 pr-3 pl-16 text-left font-normal"
                        >
                            {{ row.name }}
                        </th>
                        <td
                            v-for="(cell, index) in row.cells"
                            :key="index"
                            class="px-3 py-2 text-right whitespace-nowrap tabular-nums last:pr-6"
                        >
                            <span :class="cellClass(cell)">{{
                                cellText(cell)
                            }}</span>
                        </td>
                    </tr>
                </template>

                <template v-for="group in expenseGroups" :key="group.key">
                    <tr
                        class="h-13 border-t border-border bg-muted/40 font-semibold"
                    >
                        <th scope="row" class="px-6 text-left">
                            <span class="flex items-center gap-3">
                                <IconTile
                                    :icon="groupIcon(group)"
                                    :class="
                                        cn(
                                            'size-7',
                                            isUncategorized(group) &&
                                                'bg-pending-soft text-pending',
                                        )
                                    "
                                />
                                {{ group.name }}
                            </span>
                        </th>
                        <td
                            v-for="(cents, index) in group.totals"
                            :key="index"
                            class="px-3 text-right tabular-nums last:pr-6"
                        >
                            {{ totalText(cents) }}
                        </td>
                    </tr>
                    <template v-if="showDetails">
                        <tr
                            v-for="row in detailRows(group)"
                            :key="row.key"
                            class="h-11 border-t border-border"
                        >
                            <th
                                scope="row"
                                class="py-2 pr-3 pl-16 text-left font-normal"
                            >
                                {{ rowName(row) }}
                            </th>
                            <td
                                v-for="(cell, index) in row.cells"
                                :key="index"
                                class="px-3 py-2 text-right whitespace-nowrap tabular-nums last:pr-6"
                            >
                                <span :class="cellClass(cell)">{{
                                    cellText(cell)
                                }}</span>
                                <span
                                    v-if="cell.installment"
                                    class="block text-xs text-muted-foreground"
                                    >{{ cell.installment }}</span
                                >
                            </td>
                        </tr>
                    </template>
                </template>

                <tr class="h-11 border-t border-foreground font-semibold">
                    <th scope="row" class="px-6 text-left">Despesas</th>
                    <td
                        v-for="m in months"
                        :key="m.month"
                        class="px-3 text-right tabular-nums last:pr-6"
                    >
                        {{ formatMoney(m.expensesCents) }}
                    </td>
                </tr>
                <tr class="h-11 border-t border-foreground font-semibold">
                    <th scope="row" class="px-6 text-left">Saldo do mês</th>
                    <td
                        v-for="m in months"
                        :key="m.month"
                        :class="
                            cn(
                                'px-3 text-right tabular-nums last:pr-6',
                                m.balanceCents >= 0
                                    ? 'text-positive'
                                    : 'text-negative',
                            )
                        "
                    >
                        {{ formatSignedMoney(m.balanceCents) }}
                    </td>
                </tr>
                <tr class="h-11 border-t border-border">
                    <th scope="row" class="px-6 text-left font-normal">
                        Saldo acumulado (desde {{ monthName(currentMonth) }})
                    </th>
                    <td
                        v-for="m in months"
                        :key="m.month"
                        class="px-3 text-right text-muted-foreground tabular-nums last:pr-6"
                    >
                        {{ formatSignedMoney(m.accumulatedCents) }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
