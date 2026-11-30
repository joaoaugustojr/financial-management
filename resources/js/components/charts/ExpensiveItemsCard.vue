<script setup lang="ts">
import { Receipt } from '@lucide/vue';
import { computed } from 'vue';
import { formatMonthTitle } from '@/lib/dates';
import { formatMoney } from '@/lib/money';
import type { ExpensiveItemData } from '@/types/generated';

const props = defineProps<{
    month: string;
    items: ExpensiveItemData[];
}>();

const largest = computed(() =>
    Math.max(1, ...props.items.map((item) => item.cents)),
);

const itemTitle = (item: ExpensiveItemData) =>
    [
        item.name,
        item.subcategoryName ?? 'Sem categoria',
        item.isCard ? 'cartão' : 'conta',
    ].join(' · ');
</script>

<template>
    <section class="rounded-xl border border-border bg-card shadow-sm">
        <div class="p-6 pb-0">
            <h2 class="flex items-center gap-2 font-semibold">
                <Receipt
                    class="size-4 text-muted-foreground"
                    aria-hidden="true"
                />
                Contas mais caras
            </h2>
            <p class="mt-1 text-sm text-muted-foreground">
                {{ formatMonthTitle(month) }}, contas e lançamentos do cartão
            </p>
        </div>

        <div class="p-6">
            <p
                v-if="items.length === 0"
                class="py-8 text-center text-muted-foreground"
            >
                Nenhum gasto neste mês.
            </p>
            <ul v-else class="flex flex-col gap-1.5">
                <li
                    v-for="item in items"
                    :key="item.key"
                    class="flex min-h-9 items-center gap-4 text-sm"
                    :title="itemTitle(item)"
                >
                    <span class="w-32 shrink-0 truncate">{{ item.name }}</span>
                    <span class="flex h-3 flex-1">
                        <span
                            class="rounded-r bg-chart-1"
                            :style="{
                                width: `${(item.cents / largest) * 100}%`,
                            }"
                        />
                    </span>
                    <span
                        class="w-24 shrink-0 text-right whitespace-nowrap tabular-nums"
                        >{{ formatMoney(item.cents) }}</span
                    >
                </li>
            </ul>
        </div>
    </section>
</template>
