<script setup lang="ts">
import type { Component } from 'vue';
import { ChevronDown } from '@lucide/vue';
import { selectTriggerClass } from '@/components/ui/select';
import { cn } from '@/lib/utils';

withDefaults(defineProps<{ isEmpty?: boolean; icon?: Component }>(), {
    icon: () => ChevronDown,
});
</script>

<template>
    <button
        type="button"
        data-size="default"
        :data-placeholder="isEmpty ? '' : undefined"
        :class="cn(selectTriggerClass, 'w-full')"
    >
        <span class="flex min-w-0 items-center gap-2 truncate"><slot /></span>
        <component :is="icon" class="size-4 opacity-50" aria-hidden="true" />
    </button>
</template>
