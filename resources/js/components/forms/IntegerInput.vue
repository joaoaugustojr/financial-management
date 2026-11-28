<script setup lang="ts">
import { Input } from '@/components/ui/input';

const props = defineProps<{ maxDigits: number }>();
const model = defineModel<string>({ required: true });

const keepDigits = (event: Event) => {
    const input = event.target as HTMLInputElement;

    model.value = input.value.replace(/\D/g, '').slice(0, props.maxDigits);
    input.value = model.value;
};
</script>

<template>
    <Input
        :model-value="model"
        inputmode="numeric"
        autocomplete="off"
        :maxlength="maxDigits"
        @input="keepDigits"
    />
</template>
