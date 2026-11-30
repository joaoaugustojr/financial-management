<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { CalendarClock, Undo2 } from '@lucide/vue';
import CardStatementController from '@/actions/App/Http/Controllers/CardStatementController';
import IconTile from '@/components/IconTile.vue';
import { Button } from '@/components/ui/button';
import { formatMoney } from '@/lib/money';
import type { CardStatementData } from '@/types/generated';

const props = defineProps<{ statement: CardStatementData }>();

const undo = () =>
    router.delete(CardStatementController.unsplit.url(props.statement.id), {
        preserveScroll: true,
    });
</script>

<template>
    <section
        class="flex flex-col gap-3 rounded-xl border border-border bg-card px-6 py-4 shadow-sm sm:flex-row sm:items-center sm:justify-between"
        aria-label="Parcelado para os próximos meses"
    >
        <span class="flex min-w-0 items-center gap-3 sm:flex-1">
            <IconTile
                :icon="CalendarClock"
                class="bg-pending-soft text-pending"
            />
            <span class="flex min-w-0 flex-col">
                <span class="text-base font-semibold tracking-tight"
                    >Parcelado para os próximos meses</span
                >
                <span class="text-sm text-muted-foreground"
                    >Fatura {{ statement.cardName }} ·
                    {{ statement.splitInstallmentsCount }} ×
                    {{ formatMoney(statement.splitInstallmentCents ?? 0) }} em
                    Encargos financeiros · juros de
                    {{ formatMoney(statement.splitInterestCents ?? 0) }}</span
                >
            </span>
        </span>
        <span class="flex shrink-0 items-center justify-end gap-2">
            <span class="text-base font-semibold tracking-tight tabular-nums"
                >−
                {{
                    formatMoney(
                        statement.totalCents -
                            (statement.downPaymentCents ?? 0),
                    )
                }}</span
            >
            <Button variant="ghost" size="sm" @click="undo">
                <Undo2 />
                Desfazer
            </Button>
        </span>
    </section>
</template>
