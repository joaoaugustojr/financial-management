<script setup lang="ts">
import { Input } from '@/components/ui/input';

const props = defineProps<{ maxDigits: number }>();
const model = defineModel<string>({ required: true });

const keepDigits = (value: string | number) =>
    (model.value = String(value).replace(/\D/g, '').slice(0, props.maxDigits));
</script>

<template>
    <Input
        :model-value="model"
        inputmode="numeric"
        autocomplete="off"
        :maxlength="maxDigits"
        @update:model-value="keepDigits"
    />
</template>
