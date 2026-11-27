<script setup lang="ts">
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectLabel,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { categoryIcon } from '@/lib/categoryIcons';
import type { CategoryData } from '@/types/generated';

defineProps<{ id: string; categories: CategoryData[]; invalid?: boolean }>();
const model = defineModel<string>({ required: true });
</script>

<template>
    <Select v-model="model">
        <SelectTrigger :id="id" class="w-full" :aria-invalid="invalid">
            <SelectValue placeholder="Escolher subcategoria" />
        </SelectTrigger>
        <SelectContent>
            <SelectGroup v-for="category in categories" :key="category.id">
                <SelectLabel class="flex items-center gap-2">
                    <component
                        :is="categoryIcon(category.icon)"
                        class="size-3.5"
                        aria-hidden="true"
                    />
                    {{ category.name }}
                </SelectLabel>
                <SelectItem
                    v-for="sub in category.subcategories"
                    :key="sub.id"
                    :value="String(sub.id)"
                    :text-value="`${category.name} · ${sub.name}`"
                >
                    {{ sub.name }}
                </SelectItem>
            </SelectGroup>
        </SelectContent>
    </Select>
</template>
