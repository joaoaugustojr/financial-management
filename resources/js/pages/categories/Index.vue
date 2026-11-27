<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { GripVertical, Plus } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import CategoryController from '@/actions/App/Http/Controllers/CategoryController';
import CategoryEditor from '@/components/categories/CategoryEditor.vue';
import CategoryRow from '@/components/categories/CategoryRow.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { useReorderable } from '@/composables/useReorderable';
import type { Category } from '@/types/categories';

const props = defineProps<{
    categories: Category[];
    showArchived: boolean;
}>();

const items = ref<Category[]>([]);
watch(
    () => props.categories,
    (value) => (items.value = [...value]),
    { immediate: true },
);

const editingId = ref<number | null>(null);
const editing = computed(
    () => props.categories.find((c) => c.id === editingId.value) ?? null,
);

const openEditor = (id: number | null) => {
    editingId.value = id;

    if (window.matchMedia('(max-width: 1023px)').matches) {
        document
            .getElementById('category-editor')
            ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
};

const order = useReorderable(items, (ids) =>
    router.put(
        CategoryController.reorder.url(),
        { ids },
        { preserveScroll: true },
    ),
);

const toggleArchived = (value: boolean) =>
    router.get(CategoryController.index.url(), value ? { archived: 1 } : {}, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
</script>

<template>
    <Head title="Categorias" />

    <div class="flex flex-wrap items-end justify-between gap-4 pb-2">
        <div>
            <p
                class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
            >
                Cadastros
            </p>
            <h1 class="mt-1 text-3xl font-semibold tracking-tight">
                Categorias
            </h1>
            <p class="mt-2 text-muted-foreground">
                Arraste para mudar a ordem. Arquivar esconde das listas e mantém
                o histórico.
            </p>
        </div>
        <Button @click="openEditor(null)">
            <Plus />
            Nova categoria
        </Button>
    </div>

    <div class="flex flex-col gap-4 lg:flex-row lg:items-start">
        <Card class="min-w-0 gap-0 py-0 lg:flex-1">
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
                <div class="flex items-center gap-2">
                    <Switch
                        id="show-archived"
                        :model-value="showArchived"
                        @update:model-value="toggleArchived"
                    />
                    <Label for="show-archived">Mostrar arquivadas</Label>
                </div>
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

        <aside
            id="category-editor"
            class="scroll-mt-20 lg:sticky lg:top-24 lg:w-96"
        >
            <CategoryEditor :category="editing" @archived="editingId = null" />
        </aside>
    </div>
</template>
