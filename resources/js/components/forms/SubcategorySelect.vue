<script setup lang="ts">
import { Check, ChevronsUpDown } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Command,
    CommandEmpty,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
} from '@/components/ui/command';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { categoryIcon } from '@/lib/categoryIcons';
import type { CategoryData } from '@/types/generated';

const props = defineProps<{
    id: string;
    categories: CategoryData[];
    invalid?: boolean;
}>();
const model = defineModel<string>({ required: true });

const isOpen = ref(false);

const selected = computed(() => {
    for (const category of props.categories) {
        const sub = category.subcategories.find(
            (s) => String(s.id) === model.value,
        );

        if (sub) {
            return { category, sub };
        }
    }

    return null;
});

const choose = (id: number) => {
    model.value = String(id);
    isOpen.value = false;
};
</script>

<template>
    <Popover v-model:open="isOpen">
        <PopoverTrigger as-child>
            <Button
                :id="id"
                type="button"
                variant="outline"
                role="combobox"
                :aria-expanded="isOpen"
                :aria-invalid="invalid"
                class="w-full justify-between px-3 font-normal"
            >
                <span v-if="selected" class="flex min-w-0 items-center gap-2">
                    <component
                        :is="categoryIcon(selected.category.icon)"
                        class="text-muted-foreground"
                        aria-hidden="true"
                    />
                    <span class="truncate"
                        >{{ selected.category.name }} ·
                        {{ selected.sub.name }}</span
                    >
                </span>
                <span v-else class="text-muted-foreground"
                    >Escolher subcategoria</span
                >
                <ChevronsUpDown class="opacity-50" aria-hidden="true" />
            </Button>
        </PopoverTrigger>
        <PopoverContent
            class="w-(--reka-popover-trigger-width) p-0"
            align="start"
        >
            <Command>
                <CommandInput placeholder="Buscar subcategoria…" />
                <CommandList>
                    <CommandEmpty
                        >Nenhuma subcategoria encontrada.</CommandEmpty
                    >
                    <CommandGroup
                        v-for="category in categories"
                        :key="category.id"
                        :heading="category.name"
                    >
                        <CommandItem
                            v-for="sub in category.subcategories"
                            :key="sub.id"
                            :value="sub.id"
                            @select="choose(sub.id)"
                        >
                            <component
                                :is="categoryIcon(category.icon)"
                                class="text-muted-foreground"
                                aria-hidden="true"
                            />
                            {{ sub.name }}
                            <Check
                                v-if="String(sub.id) === model"
                                class="ml-auto"
                                aria-hidden="true"
                            />
                        </CommandItem>
                    </CommandGroup>
                </CommandList>
            </Command>
        </PopoverContent>
    </Popover>
</template>
