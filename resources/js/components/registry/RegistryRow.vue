<script setup lang="ts">
import { cn } from '@/lib/utils';

defineProps<{ selected: boolean; dimmed?: boolean }>();
</script>

<template>
    <li
        :class="
            cn(
                'flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-border px-6 py-3 last:border-b-0',
                selected ? 'bg-accent' : 'hover:bg-muted',
                dimmed && 'opacity-60',
            )
        "
    >
        <slot />
    </li>
</template>
