<script setup lang="ts">
import { Input } from '@/components/ui/input';

defineProps<{ id: string; invalid?: boolean }>();
const model = defineModel<string>({ required: true });
</script>

<template>
    <div class="relative">
        <span
            class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-muted-foreground"
            aria-hidden="true"
            >R$</span
        >
        <Input
            :id="id"
            v-model="model"
            inputmode="decimal"
            placeholder="0,00"
            class="pl-9 tabular-nums"
            :aria-invalid="invalid"
        />
    </div>
</template>
