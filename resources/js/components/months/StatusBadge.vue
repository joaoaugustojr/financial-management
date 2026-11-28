<script setup lang="ts">
import { computed } from 'vue';
import { cn } from '@/lib/utils';
import type { BillStatus } from '@/types/generated';

const props = defineProps<{ status: BillStatus; label: string }>();

const toneClass = computed(
    () =>
        ({
            paid: 'bg-positive-soft text-positive',
            pending: 'bg-pending-soft text-pending',
            overdue: 'bg-negative-soft text-negative',
        })[props.status],
);
</script>

<template>
    <span
        :class="
            cn(
                'inline-flex h-6 shrink-0 items-center gap-1.5 rounded-md px-2 text-xs font-medium whitespace-nowrap',
                toneClass,
            )
        "
    >
        <span class="size-1.5 rounded-full bg-current" aria-hidden="true" />
        {{ label }}
    </span>
</template>
