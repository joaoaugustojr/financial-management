<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';

const name = usePage().props.name;
</script>

<template>
    <div
        class="flex size-8 items-center justify-center rounded-lg bg-primary text-sm font-bold text-primary-foreground"
        aria-hidden="true"
    >
        C
    </div>
    <span class="ml-1 truncate text-sm font-semibold tracking-tight">{{
        name
    }}</span>
</template>
