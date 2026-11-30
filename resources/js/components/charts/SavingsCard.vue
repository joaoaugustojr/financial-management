<script setup lang="ts">
import { TrendingDown } from '@lucide/vue';
import { computed } from 'vue';
import IconTile from '@/components/IconTile.vue';
import StatusBadge from '@/components/months/StatusBadge.vue';
import { formatMonthTitle, monthName } from '@/lib/dates';
import { formatMoney } from '@/lib/money';
import type { SavingData, SavingsData } from '@/types/generated';

const props = defineProps<{
    savings: SavingsData | null;
}>();

const largest = computed(() =>
    Math.max(
        1,
        ...(props.savings?.items ?? []).flatMap((item) => [
            item.currentCents,
            item.averageCents,
        ]),
    ),
);

const share = (cents: number) => `${(cents / largest.value) * 100}%`;

const percentAbove = (item: SavingData) =>
    item.averageCents === 0
        ? 'novo'
        : `+${Math.round((item.currentCents / item.averageCents - 1) * 100)}% acima`;

const historyLabel = (count: number) =>
    count === 1 ? 'média do mês anterior' : `média dos últimos ${count} meses`;

const itemTitle = (savings: SavingsData, item: SavingData) =>
    `${item.name}: ${monthName(savings.month)} ${formatMoney(item.currentCents)}, ${historyLabel(savings.historyMonthsCount)} ${formatMoney(item.averageCents)}`;
</script>

<template>
    <section class="rounded-xl border border-border bg-card shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4 p-6">
            <div>
                <h2 class="flex items-center gap-3 font-semibold">
                    <IconTile
                        :icon="TrendingDown"
                        class="size-7 bg-positive-soft text-positive"
                    />
                    Onde economizar
                </h2>
                <p class="mt-1 ml-10 text-sm text-muted-foreground">
                    <template v-if="savings">
                        Gastos de {{ monthName(savings.month) }} acima da
                        própria
                        {{ historyLabel(savings.historyMonthsCount) }}
                    </template>
                    <template v-else>
                        Gastos do mês acima da própria média dos meses
                        anteriores
                    </template>
                </p>
            </div>
            <div
                v-if="savings && savings.items.length > 0"
                class="flex gap-4 text-sm text-muted-foreground"
            >
                <span class="flex items-center gap-2">
                    <span class="h-2 w-3.5 rounded-xs bg-chart-1" />
                    {{ formatMonthTitle(savings.month).split(' ')[0] }}
                </span>
                <span class="flex items-center gap-2">
                    <span class="h-3.5 w-0.5 rounded-xs bg-foreground" />
                    Média
                </span>
            </div>
        </div>

        <p
            v-if="!savings"
            class="border-t border-border px-6 py-8 text-center text-muted-foreground"
        >
            Abra mais um mês para comparar com a média.
        </p>
        <p
            v-else-if="savings.items.length === 0"
            class="border-t border-border px-6 py-8 text-center text-muted-foreground"
        >
            Nenhuma conta acima da média neste mês.
        </p>
        <ul v-else class="divide-y divide-border border-t border-border">
            <li
                v-for="item in savings.items"
                :key="item.key"
                class="grid items-center gap-x-5 gap-y-3 px-6 py-3.5 md:grid-cols-3"
            >
                <div class="min-w-0">
                    <div class="truncate font-medium">{{ item.name }}</div>
                    <div class="text-sm text-muted-foreground">
                        {{ item.categoryName }}
                    </div>
                </div>
                <div class="relative h-3" :title="itemTitle(savings, item)">
                    <span
                        class="absolute inset-y-0 left-0 rounded-r bg-chart-1"
                        :style="{ width: share(item.currentCents) }"
                    />
                    <span
                        class="absolute -top-1 h-5 w-0.5 -translate-x-1/2 rounded-xs bg-foreground"
                        :style="{ left: share(item.averageCents) }"
                    />
                </div>
                <div class="flex flex-wrap items-center gap-2.5 md:justify-end">
                    <StatusBadge tone="negative" :label="percentAbove(item)" />
                    <span class="tabular-nums"
                        >economize
                        <strong class="font-semibold text-positive">{{
                            formatMoney(item.currentCents - item.averageCents)
                        }}</strong></span
                    >
                </div>
            </li>
        </ul>
    </section>
</template>
