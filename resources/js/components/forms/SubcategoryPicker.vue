<script setup lang="ts">
import { ArrowLeft, Check, Plus, X } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import CommandCreateItem from '@/components/forms/CommandCreateItem.vue';
import PickerButton from '@/components/forms/PickerButton.vue';
import {
    Command,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
    CommandSeparator,
} from '@/components/ui/command';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { categoryIcon } from '@/lib/categoryIcons';
import type { CategoryData } from '@/types/generated';

export type NewSubcategory = {
    name: string;
    categoryId: number | null;
    categoryName: string | null;
};

const props = defineProps<{
    categories: CategoryData[];
    subcategoryId: number | null;
    placeholder?: string;
    clearable?: boolean;
}>();
const emit = defineEmits<{
    pick: [subcategoryId: number];
    create: [subcategory: NewSubcategory];
    clear: [];
}>();
const isOpen = defineModel<boolean>('open', { required: true });

const step = ref<'search' | 'category' | 'new-category'>('search');
const pendingName = ref('');

watch(isOpen, (open) => {
    if (!open) {
        step.value = 'search';
    }
});

const active = computed(() =>
    props.categories
        .filter((category) => !category.archived)
        .map((category) => ({
            ...category,
            subcategories: category.subcategories.filter(
                (sub) => !sub.archived,
            ),
        })),
);

const selected = computed(() => {
    for (const category of props.categories) {
        const sub = category.subcategories.find(
            (sub) => sub.id === props.subcategoryId,
        );

        if (sub) {
            return { category, sub };
        }
    }

    return null;
});

const pick = (subcategoryId: number) => {
    isOpen.value = false;
    emit('pick', subcategoryId);
};

const clear = () => {
    isOpen.value = false;
    emit('clear');
};

const startCreating = (name: string) => {
    pendingName.value = name;
    step.value = 'category';
};

const create = (categoryId: number | null, categoryName: string | null) => {
    isOpen.value = false;
    emit('create', { name: pendingName.value, categoryId, categoryName });
};
</script>

<template>
    <Popover v-model:open="isOpen">
        <PopoverTrigger as-child>
            <PickerButton
                role="combobox"
                :aria-expanded="isOpen"
                :aria-label="`Subcategoria: ${selected ? `${selected.category.name} · ${selected.sub.name}` : 'nenhuma'}`"
                :is-empty="!selected"
            >
                <template v-if="selected">
                    <component
                        :is="categoryIcon(selected.category.icon)"
                        aria-hidden="true"
                    />
                    <span class="truncate">{{ selected.sub.name }}</span>
                </template>
                <template v-else>{{ placeholder ?? 'Escolher…' }}</template>
            </PickerButton>
        </PopoverTrigger>
        <PopoverContent class="w-72 p-0" align="start">
            <Command v-if="step === 'search'" key="search">
                <CommandInput placeholder="Buscar ou criar subcategoria…" />
                <CommandList>
                    <CommandGroup v-if="clearable && selected">
                        <CommandItem value="clear" @select="clear">
                            <X
                                class="text-muted-foreground"
                                aria-hidden="true"
                            />
                            Sem subcategoria
                        </CommandItem>
                    </CommandGroup>
                    <CommandGroup
                        v-for="category in active"
                        :key="category.id"
                        :heading="category.name"
                    >
                        <CommandItem
                            v-for="sub in category.subcategories"
                            :key="sub.id"
                            :value="sub.id"
                            @select="pick(sub.id)"
                        >
                            <component
                                :is="categoryIcon(category.icon)"
                                class="text-muted-foreground"
                                aria-hidden="true"
                            />
                            {{ sub.name }}
                            <Check
                                v-if="sub.id === subcategoryId"
                                class="ml-auto"
                                aria-hidden="true"
                            />
                        </CommandItem>
                    </CommandGroup>
                    <CommandCreateItem
                        label="Criar subcategoria"
                        :existing="[]"
                        @create="startCreating"
                    />
                </CommandList>
            </Command>

            <Command v-else-if="step === 'category'" key="category">
                <div class="flex items-center gap-2 border-b px-3 py-2 text-sm">
                    <button
                        type="button"
                        class="rounded-sm p-1 hover:bg-accent focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
                        aria-label="Voltar"
                        @click="step = 'search'"
                    >
                        <ArrowLeft class="size-4" aria-hidden="true" />
                    </button>
                    <span class="truncate"
                        >Categoria de <strong>“{{ pendingName }}”</strong></span
                    >
                </div>
                <CommandInput placeholder="Buscar categoria…" />
                <CommandList>
                    <CommandGroup heading="Na categoria">
                        <CommandItem
                            v-for="category in active"
                            :key="category.id"
                            :value="category.id"
                            @select="create(category.id, null)"
                        >
                            <component
                                :is="categoryIcon(category.icon)"
                                class="text-muted-foreground"
                                aria-hidden="true"
                            />
                            {{ category.name }}
                        </CommandItem>
                    </CommandGroup>
                    <CommandSeparator />
                    <CommandGroup>
                        <CommandItem
                            value="new-category"
                            @select="step = 'new-category'"
                        >
                            <Plus aria-hidden="true" />
                            Nova categoria…
                        </CommandItem>
                    </CommandGroup>
                </CommandList>
            </Command>

            <Command v-else key="new-category">
                <div class="flex items-center gap-2 border-b px-3 py-2 text-sm">
                    <button
                        type="button"
                        class="rounded-sm p-1 hover:bg-accent focus-visible:ring-3 focus-visible:ring-ring/50 focus-visible:outline-none"
                        aria-label="Voltar"
                        @click="step = 'category'"
                    >
                        <ArrowLeft class="size-4" aria-hidden="true" />
                    </button>
                    <span class="truncate"
                        >Nova categoria para
                        <strong>“{{ pendingName }}”</strong></span
                    >
                </div>
                <CommandInput placeholder="Nome da categoria…" />
                <CommandList>
                    <CommandCreateItem
                        label="Criar categoria"
                        :existing="categories.map((category) => category.name)"
                        @create="(name) => create(null, name)"
                    />
                </CommandList>
            </Command>
        </PopoverContent>
    </Popover>
</template>
