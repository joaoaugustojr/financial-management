<script lang="ts">
import type { SpendingMonthData } from '@/types/generated';

export type SpendingPoint = SpendingMonthData & { index: number };

export type TooltipLine = {
    label: string;
    cents: number;
    color?: string;
    dashed?: boolean;
};

export type TooltipContent = {
    title: string;
    lines: TooltipLine[];
    total: TooltipLine & { tone?: 'positive' | 'negative' };
};
</script>

<script setup lang="ts">
import { computed } from 'vue';
import { formatMoney, formatSignedMoney } from '@/lib/money';
import { cn } from '@/lib/utils';

const props = defineProps<{
    payload?: SpendingPoint;
    content: (point: SpendingPoint) => TooltipContent;
}>();

const tooltip = computed(() =>
    props.payload === undefined ? null : props.content(props.payload),
);
</script>

<template>
    <div
        v-if="tooltip"
        class="grid min-w-52 gap-1.5 rounded-lg border border-border bg-popover px-3 py-2.5 text-sm text-popover-foreground shadow-lg"
    >
        <strong class="font-semibold">{{ tooltip.title }}</strong>
        <div
            v-for="line in tooltip.lines"
            :key="line.label"
            class="flex items-center justify-between gap-4"
        >
            <span class="flex items-center gap-2">
                <span
                    :class="
                        cn(
                            'w-2.5 shrink-0',
                            line.dashed
                                ? 'border-t-2 border-dashed'
                                : 'h-2.5 rounded-xs',
                        )
                    "
                    :style="
                        line.dashed
                            ? { borderColor: line.color }
                            : { backgroundColor: line.color }
                    "
                />
                {{ line.label }}
            </span>
            <span class="font-medium tabular-nums">{{
                formatMoney(line.cents)
            }}</span>
        </div>
        <div class="flex justify-between gap-4 border-t border-border pt-1.5">
            <span class="text-muted-foreground">{{ tooltip.total.label }}</span>
            <span
                :class="
                    cn(
                        'font-semibold tabular-nums',
                        tooltip.total.tone === 'positive' && 'text-positive',
                        tooltip.total.tone === 'negative' && 'text-negative',
                    )
                "
                >{{
                    tooltip.total.tone
                        ? formatSignedMoney(tooltip.total.cents)
                        : formatMoney(tooltip.total.cents)
                }}</span
            >
        </div>
    </div>
</template>
