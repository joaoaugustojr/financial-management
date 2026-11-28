<script setup lang="ts">
import { Input } from '@/components/ui/input';
import { centsToInput } from '@/lib/money';

defineProps<{ id: string; invalid?: boolean }>();
const model = defineModel<string>({ required: true });

const formatAsCents = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const digits = input.value.replace(/\D/g, '').slice(0, 13);

    model.value = digits === '' ? '' : centsToInput(Number(digits));
    input.value = model.value;
};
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
            :model-value="model"
            inputmode="numeric"
            autocomplete="off"
            placeholder="0,00"
            class="pl-9 tabular-nums"
            :aria-invalid="invalid"
            @input="formatAsCents"
        />
    </div>
</template>
