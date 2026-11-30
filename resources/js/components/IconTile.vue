<script setup lang="ts">
import type { Component, HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

const props = defineProps<{
    icon: Component;
    class?: HTMLAttributes['class'];
}>();
</script>

<template>
    <span
        :class="
            cn(
                'flex size-9 shrink-0 items-center justify-center rounded-lg bg-secondary text-foreground',
                props.class,
            )
        "
    >
        <component :is="icon" class="size-4" aria-hidden="true" />
    </span>
</template>
