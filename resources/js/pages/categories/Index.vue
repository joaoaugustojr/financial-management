<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { GripVertical, Plus } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import CategoryController from '@/actions/App/Http/Controllers/CategoryController';
import CategoryEditor from '@/components/categories/CategoryEditor.vue';
import CategoryRow from '@/components/categories/CategoryRow.vue';
import RegistryHeader from '@/components/registry/RegistryHeader.vue';
import RegistrySplit from '@/components/registry/RegistrySplit.vue';
import ShowArchivedSwitch from '@/components/registry/ShowArchivedSwitch.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useEditorFocus } from '@/composables/useEditorFocus';
import { useReorderable } from '@/composables/useReorderable';
import type { CategoryData } from '@/types/generated';

const props = defineProps<{
    categories: CategoryData[];
    showArchived: boolean;
}>();

const items = ref<CategoryData[]>([]);
watch(
    () => props.categories,
    (value) => (items.value = [...value]),
    { immediate: true },
);

const editingId = ref<number | null>(null);
const editing = computed(
    () => props.categories.find((c) => c.id === editingId.value) ?? null,
);
const openEditor = useEditorFocus(editingId);

const order = useReorderable(items, (ids) =>
    router.put(
        CategoryController.reorder.url(),
        { ids },
        { preserveScroll: true },
    ),
);
</script>

<template>
    <Head title="Categorias" />

    <RegistryHeader
        title="Categorias"
        description="Arraste para mudar a ordem. Arquivar esconde das listas e mantém o histórico."
    >
        <template #actions>
            <Button @click="openEditor(null)">
                <Plus />
                Nova categoria
            </Button>
        </template>
    </RegistryHeader>

    <RegistrySplit>
        <Card class="gap-0 py-0">
            <CardHeader
                class="flex flex-row items-center justify-between gap-4 py-5"
            >
                <div>
                    <CardTitle>Categorias e subcategorias</CardTitle>
                    <CardDescription class="mt-1"
                        >{{ items.length }}
                        {{
                            items.length === 1 ? 'categoria' : 'categorias'
                        }}</CardDescription
                    >
                </div>
                <ShowArchivedSwitch :show-archived="showArchived" />
            </CardHeader>

            <div class="border-t border-border">
                <CategoryRow
                    v-for="category in items"
                    :key="category.id"
                    :category="category"
                    :is-selected="category.id === editingId"
                    :draggable="!category.archived"
                    :class="
                        order.draggingId.value === category.id && 'opacity-50'
                    "
                    @dragstart="order.onDragStart(category, $event)"
                    @dragover.prevent="order.onDragOver(category)"
                    @dragend="order.onDragEnd"
                    @edit="openEditor(category.id)"
                >
                    <template #handle>
                        <button
                            type="button"
                            class="cursor-grab text-muted-foreground"
                            :aria-label="`Reordenar ${category.name} (setas para cima e para baixo)`"
                            @keydown="order.onHandleKey(category, $event)"
                        >
                            <GripVertical class="size-4" aria-hidden="true" />
                        </button>
                    </template>
                </CategoryRow>
                <p
                    v-if="items.length === 0"
                    class="px-6 py-10 text-center text-muted-foreground"
                >
                    Nenhuma categoria ainda. Crie a primeira ao lado.
                </p>
            </div>
        </Card>

        <template #editor>
            <CategoryEditor :category="editing" @archived="editingId = null" />
        </template>
    </RegistrySplit>
</template>
