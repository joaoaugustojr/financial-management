<script setup lang="ts">
import { computed } from 'vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

const props = defineProps<{
    id: string;
    options: { value: string; label: string }[];
    placeholder?: string;
    invalid?: boolean;
    noneLabel?: string;
}>();
const model = defineModel<string | null>({ required: true });

const NONE = '__none__';
const selected = computed({
    get: () => model.value ?? (props.noneLabel ? NONE : ''),
    set: (value: string) => (model.value = value === NONE ? null : value),
});
</script>

<template>
    <Select v-model="selected">
        <SelectTrigger :id="id" class="w-full" :aria-invalid="invalid">
            <SelectValue :placeholder="placeholder" />
        </SelectTrigger>
        <SelectContent>
            <SelectItem v-if="noneLabel" :value="NONE">{{
                noneLabel
            }}</SelectItem>
            <SelectItem
                v-for="option in options"
                :key="option.value"
                :value="option.value"
            >
                {{ option.label }}
            </SelectItem>
        </SelectContent>
    </Select>
</template>
