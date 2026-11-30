<script setup lang="ts">
import { computed } from 'vue';
import { cn } from '@/lib/utils';

const props = defineProps<{
    tone: 'positive' | 'pending' | 'negative';
    label: string;
}>();

const toneClass = computed(
    () =>
        ({
            positive: 'bg-positive-soft text-positive',
            pending: 'bg-pending-soft text-pending',
            negative: 'bg-negative-soft text-negative',
        })[props.tone],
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
