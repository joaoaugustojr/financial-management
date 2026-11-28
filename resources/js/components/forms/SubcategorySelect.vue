<script setup lang="ts">
import { Check } from '@lucide/vue';
import { computed, ref } from 'vue';
import PickerButton from '@/components/forms/PickerButton.vue';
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
            <PickerButton
                :id="id"
                role="combobox"
                :aria-expanded="isOpen"
                :aria-invalid="invalid"
                :is-empty="!selected"
            >
                <template v-if="selected">
                    <component
                        :is="categoryIcon(selected.category.icon)"
                        aria-hidden="true"
                    />
                    <span class="truncate"
                        >{{ selected.category.name }} ·
                        {{ selected.sub.name }}</span
                    >
                </template>
                <template v-else>Escolher subcategoria</template>
            </PickerButton>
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
