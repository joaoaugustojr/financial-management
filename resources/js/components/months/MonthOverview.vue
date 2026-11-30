<script setup lang="ts">
import { ArrowDownCircle, ArrowUpCircle, Target, Wallet } from '@lucide/vue';
import { computed } from 'vue';
import StatusBadge from '@/components/months/StatusBadge.vue';
import { plural } from '@/lib/plural';
import { formatMoney, formatSignedMoney } from '@/lib/money';
import { cn } from '@/lib/utils';
import type { MonthSummaryData } from '@/types/generated';

const props = defineProps<{ summary: MonthSummaryData }>();

const balance = computed(
    () => props.summary.incomeCents - props.summary.expensesCents,
);
const cameInCents = computed(
    () => props.summary.receivedCents + props.summary.repaidCents,
);
const wentOutCents = computed(
    () => props.summary.paidCents + props.summary.lentCents,
);
const realized = computed(() => cameInCents.value - wentOutCents.value);
const usedPercent = computed(() =>
    props.summary.incomeCents === 0
        ? 0
        : Math.round(
              (props.summary.expensesCents / props.summary.incomeCents) * 100,
          ),
);
</script>

<template>
    <section
        class="grid gap-3 sm:grid-cols-2 sm:gap-4 xl:grid-cols-4"
        aria-label="Resumo do mês"
    >
        <div
            class="flex flex-col gap-3 rounded-xl border border-border bg-hero p-6 text-hero-foreground shadow-sm"
        >
            <span
                class="flex items-center gap-2 text-sm font-medium text-hero-muted"
            >
                <Target class="size-4" aria-hidden="true" />
                Saldo previsto ·
                {{ balance >= 0 ? 'sobra no mês' : 'falta no mês' }}
            </span>
            <span
                :class="
                    cn(
                        'text-3xl font-semibold tracking-tight tabular-nums',
                        balance >= 0
                            ? 'text-hero-positive'
                            : 'text-hero-negative',
                    )
                "
                >{{ formatSignedMoney(balance) }}</span
            >
            <div
                class="h-1.5 overflow-hidden rounded-full bg-hero-muted/30"
                role="img"
                :aria-label="`As despesas usam ${usedPercent}% das receitas`"
            >
                <div
                    class="h-full rounded-full bg-hero-foreground"
                    :style="{ width: `${Math.min(usedPercent, 100)}%` }"
                />
            </div>
            <span class="text-xs text-hero-muted">
                Receitas
                <strong
                    class="font-semibold text-hero-foreground tabular-nums"
                    >{{ formatMoney(summary.incomeCents) }}</strong
                >
                − despesas
                <strong
                    class="font-semibold text-hero-foreground tabular-nums"
                    >{{ formatMoney(summary.expensesCents) }}</strong
                >
                · despesas usam {{ usedPercent }}%
            </span>
        </div>

        <div
            class="flex flex-col gap-3 rounded-xl border border-border bg-card p-6 shadow-sm"
        >
            <span
                class="flex items-center gap-2 text-sm font-medium text-muted-foreground"
            >
                <Wallet class="size-4" aria-hidden="true" />
                Saldo realizado
            </span>
            <span
                :class="
                    cn(
                        'text-2xl font-semibold tracking-tight tabular-nums',
                        realized >= 0 ? 'text-positive' : 'text-negative',
                    )
                "
                >{{ formatSignedMoney(realized) }}</span
            >
            <span class="text-sm text-muted-foreground tabular-nums">
                Entrou {{ formatMoney(cameInCents) }} · saiu
                {{ formatMoney(wentOutCents) }}
            </span>
        </div>

        <div
            class="flex flex-col gap-3 rounded-xl border border-border bg-card p-6 shadow-sm"
        >
            <span
                class="flex items-center gap-2 text-sm font-medium text-muted-foreground"
            >
                <ArrowDownCircle class="size-4" aria-hidden="true" />
                Receitas
            </span>
            <span class="text-2xl font-semibold tracking-tight tabular-nums">{{
                formatMoney(summary.incomeCents)
            }}</span>
            <div class="flex flex-wrap gap-2">
                <StatusBadge
                    tone="positive"
                    :label="`${formatMoney(summary.receivedCents)} recebido`"
                />
            </div>
        </div>

        <div
            class="flex flex-col gap-3 rounded-xl border border-border bg-card p-6 shadow-sm"
        >
            <span
                class="flex items-center gap-2 text-sm font-medium text-muted-foreground"
            >
                <ArrowUpCircle class="size-4" aria-hidden="true" />
                Minhas despesas
            </span>
            <span class="text-2xl font-semibold tracking-tight tabular-nums">{{
                formatMoney(summary.expensesCents)
            }}</span>
            <div class="flex flex-wrap gap-2">
                <StatusBadge
                    tone="pending"
                    :label="`${summary.pendingCount} a pagar`"
                />
                <StatusBadge
                    v-if="summary.overdueCount > 0"
                    tone="negative"
                    :label="plural(summary.overdueCount, 'vencida', 'vencidas')"
                />
            </div>
        </div>
    </section>
</template>
