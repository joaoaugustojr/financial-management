<script setup lang="ts">
import { ArrowDownUp, ChevronDown } from '@lucide/vue';
import { computed, ref } from 'vue';
import { formatMonthName, monthName } from '@/lib/dates';
import { formatMoney } from '@/lib/money';
import { cn } from '@/lib/utils';
import type {
    SpendingChangeData,
    SpendingComparisonData,
} from '@/types/generated';

const props = defineProps<{
    month: string;
    comparison: SpendingComparisonData | null;
}>();

const difference = (change: SpendingChangeData) =>
    change.currentCents - change.previousCents;

const largest = computed(() =>
    Math.max(
        1,
        ...[
            ...(props.comparison?.categories ?? []),
            ...Object.values(
                props.comparison?.subcategoriesByCategory ?? {},
            ).flat(),
        ].map((change) => Math.abs(difference(change))),
    ),
);

const barWidth = (change: SpendingChangeData) =>
    `${(Math.abs(difference(change)) / largest.value) * 100}%`;

const changeLabel = (change: SpendingChangeData) => {
    const cents = difference(change);

    if (cents === 0) {
        return 'sem mudança';
    }

    return `${cents > 0 ? '▲' : '▼'} ${formatMoney(Math.abs(cents))}`;
};

const changeTitle = (change: SpendingChangeData) => {
    const cents = difference(change);
    const verb = cents > 0 ? 'subiu' : cents < 0 ? 'caiu' : 'ficou igual';

    return `${change.name}: ${verb} (${formatMoney(change.previousCents)} → ${formatMoney(change.currentCents)})`;
};

const subcategoriesOf = (change: SpendingChangeData) =>
    props.comparison?.subcategoriesByCategory[change.key] ?? [];

const expanded = ref(new Set<string>());
const toggle = (key: string) => {
    const next = new Set(expanded.value);

    if (next.has(key)) {
        next.delete(key);
    } else {
        next.add(key);
    }

    expanded.value = next;
};

const rows = computed(() =>
    (props.comparison?.categories ?? []).flatMap((change) => [
        { change, isSubcategory: false },
        ...(expanded.value.has(change.key)
            ? subcategoriesOf(change).map((sub) => ({
                  change: sub,
                  isSubcategory: true,
              }))
            : []),
    ]),
);

const title = computed(() =>
    props.comparison
        ? `${formatMonthName(props.month)} vs ${monthName(props.comparison.previousMonth)}`
        : 'Mês vs anterior',
);
</script>

<template>
    <section class="rounded-xl border border-border bg-card shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4 p-6 pb-0">
            <div>
                <h2 class="flex items-center gap-2 font-semibold">
                    <ArrowDownUp
                        class="size-4 text-muted-foreground"
                        aria-hidden="true"
                    />
                    {{ title }}
                </h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Quanto cada categoria subiu ou caiu
                </p>
            </div>
            <div
                v-if="comparison"
                class="flex gap-4 text-sm text-muted-foreground"
            >
                <span class="flex items-center gap-2">
                    <span class="size-2.5 rounded-xs bg-chart-up" />
                    Subiu
                </span>
                <span class="flex items-center gap-2">
                    <span class="size-2.5 rounded-xs bg-chart-down" />
                    Caiu
                </span>
            </div>
        </div>

        <div class="p-6">
            <p
                v-if="!comparison"
                class="py-8 text-center text-muted-foreground"
            >
                Abra o mês anterior a este para comparar os dois.
            </p>

            <template v-else>
                <ul class="flex flex-col gap-1">
                    <li
                        v-for="{ change, isSubcategory } in rows"
                        :key="change.key"
                        :class="
                            cn(
                                'flex items-center',
                                isSubcategory ? 'min-h-8 text-sm' : 'min-h-10',
                            )
                        "
                        :title="changeTitle(change)"
                    >
                        <span
                            v-if="isSubcategory"
                            class="w-28 shrink-0 truncate pl-5 text-muted-foreground sm:w-40"
                            >{{ change.name }}</span
                        >
                        <button
                            v-else-if="subcategoriesOf(change).length > 0"
                            type="button"
                            class="flex w-28 shrink-0 items-center gap-1 rounded-md text-left font-medium focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none sm:w-40"
                            :aria-expanded="expanded.has(change.key)"
                            @click="toggle(change.key)"
                        >
                            <ChevronDown
                                :class="
                                    cn(
                                        'size-4 shrink-0 text-muted-foreground transition-transform',
                                        !expanded.has(change.key) &&
                                            '-rotate-90',
                                    )
                                "
                                aria-hidden="true"
                            />
                            <span class="truncate">{{ change.name }}</span>
                        </button>
                        <span
                            v-else
                            class="w-28 shrink-0 truncate pl-5 font-medium sm:w-40"
                            >{{ change.name }}</span
                        >
                        <span
                            class="flex h-6 flex-1 items-center justify-end border-r border-foreground pr-0.5"
                        >
                            <span
                                v-if="difference(change) < 0"
                                class="h-3 rounded-l bg-chart-down"
                                :style="{ width: barWidth(change) }"
                            />
                        </span>
                        <span class="flex h-6 flex-1 items-center pl-0.5">
                            <span
                                v-if="difference(change) > 0"
                                class="h-3 rounded-r bg-chart-up"
                                :style="{ width: barWidth(change) }"
                            />
                        </span>
                        <span
                            :class="
                                cn(
                                    'w-28 shrink-0 text-right whitespace-nowrap tabular-nums sm:w-32',
                                    isSubcategory && 'text-muted-foreground',
                                )
                            "
                            >{{ changeLabel(change) }}</span
                        >
                    </li>
                </ul>

                <div
                    v-if="comparison.risingSubcategories.length > 0"
                    class="mt-4 border-t border-border"
                >
                    <p
                        class="pt-4 pb-2 text-xs font-medium tracking-wider text-muted-foreground uppercase"
                    >
                        Contas que mais subiram
                    </p>
                    <ul>
                        <li
                            v-for="change in comparison.risingSubcategories"
                            :key="change.key"
                            class="flex justify-between gap-4 py-2.5"
                            :title="changeTitle(change)"
                        >
                            <span class="min-w-0 truncate"
                                >{{ change.name }}
                                <span class="text-muted-foreground"
                                    >· {{ change.categoryName }}</span
                                ></span
                            >
                            <span class="whitespace-nowrap tabular-nums">{{
                                changeLabel(change)
                            }}</span>
                        </li>
                    </ul>
                </div>
            </template>
        </div>
    </section>
</template>
