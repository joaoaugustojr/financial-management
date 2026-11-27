<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import {
    Archive,
    ArchiveRestore,
    GripVertical,
    Pencil,
    Plus,
} from '@lucide/vue';
import { ref, watch } from 'vue';
import CategoryController from '@/actions/App/Http/Controllers/CategoryController';
import SubcategoryController from '@/actions/App/Http/Controllers/SubcategoryController';
import InlineNameForm from '@/components/categories/InlineNameForm.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useReorderable } from '@/composables/useReorderable';
import { categoryIcon } from '@/lib/categoryIcons';
import type { Category, Subcategory } from '@/types/categories';

const props = defineProps<{ category: Category; isSelected: boolean }>();
defineEmits<{ edit: [] }>();

const subcategories = ref<Subcategory[]>([]);
watch(
    () => props.category.subcategories,
    (value) => (subcategories.value = [...value]),
    { immediate: true },
);

const isAdding = ref(false);
const renamingId = ref<number | null>(null);

const subOrder = useReorderable(subcategories, (ids) =>
    router.put(
        SubcategoryController.reorder.url(props.category.id),
        { ids },
        { preserveScroll: true },
    ),
);

const setArchived = (subcategory: Subcategory, archived: boolean) => {
    const action = archived
        ? SubcategoryController.archive
        : SubcategoryController.restore;
    router.patch(action.url(subcategory.id), {}, { preserveScroll: true });
};

const restoreCategory = () =>
    router.patch(
        CategoryController.restore.url(props.category.id),
        {},
        { preserveScroll: true },
    );

const activeCount = () =>
    props.category.subcategories.filter((sub) => !sub.archived).length;
</script>

<template>
    <div class="border-t border-border first:border-t-0">
        <div
            :class="[
                'flex items-center gap-3 px-6 py-3',
                isSelected ? 'bg-accent' : 'hover:bg-muted',
                category.archived && 'opacity-60',
            ]"
        >
            <slot name="handle" />
            <span
                class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-secondary text-foreground"
            >
                <component
                    :is="categoryIcon(category.icon)"
                    class="size-4"
                    aria-hidden="true"
                />
            </span>
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2 font-semibold">
                    <span class="truncate">{{ category.name }}</span>
                    <Badge v-if="category.archived" variant="outline"
                        >Arquivada</Badge
                    >
                </div>
                <div class="text-sm text-muted-foreground">
                    {{ activeCount() }}
                    {{ activeCount() === 1 ? 'subcategoria' : 'subcategorias' }}
                </div>
            </div>
            <div class="flex items-center gap-1">
                <Button
                    v-if="category.archived"
                    variant="ghost"
                    size="sm"
                    :aria-label="`Restaurar ${category.name}`"
                    @click="restoreCategory"
                >
                    <ArchiveRestore />
                    <span class="hidden sm:inline">Restaurar</span>
                </Button>
                <template v-else>
                    <Button
                        variant="ghost"
                        size="sm"
                        :aria-label="`Editar ${category.name}`"
                        @click="$emit('edit')"
                    >
                        <Pencil />
                        <span class="hidden sm:inline">Editar</span>
                    </Button>
                    <Button
                        variant="ghost"
                        size="sm"
                        :aria-label="`Nova subcategoria em ${category.name}`"
                        @click="isAdding = true"
                    >
                        <Plus />
                        <span class="hidden sm:inline">Subcategoria</span>
                    </Button>
                </template>
            </div>
        </div>

        <ul class="flex flex-col">
            <li
                v-for="sub in subcategories"
                :key="sub.id"
                :draggable="renamingId !== sub.id && !sub.archived"
                :class="[
                    'flex items-center gap-3 border-t border-border py-2 pr-6 pl-16 hover:bg-muted',
                    subOrder.draggingId.value === sub.id && 'opacity-50',
                ]"
                @dragstart.stop="subOrder.onDragStart(sub, $event)"
                @dragover.prevent.stop="subOrder.onDragOver(sub)"
                @dragend.stop="subOrder.onDragEnd"
            >
                <button
                    type="button"
                    class="cursor-grab text-muted-foreground"
                    :aria-label="`Reordenar ${sub.name} (setas para cima e para baixo)`"
                    @keydown="subOrder.onHandleKey(sub, $event)"
                >
                    <GripVertical class="size-4" aria-hidden="true" />
                </button>

                <div v-if="renamingId === sub.id" class="flex-1">
                    <InlineNameForm
                        :url="SubcategoryController.update.url(sub.id)"
                        method="patch"
                        :label="`Novo nome de ${sub.name}`"
                        :initial-name="sub.name"
                        @done="renamingId = null"
                    />
                </div>
                <template v-else>
                    <span
                        :class="[
                            'flex-1 truncate text-sm',
                            sub.archived &&
                                'text-muted-foreground line-through',
                        ]"
                        >{{ sub.name }}</span
                    >
                    <Button
                        v-if="!sub.archived"
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="`Renomear ${sub.name}`"
                        @click="renamingId = sub.id"
                    >
                        <Pencil />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="
                            sub.archived
                                ? `Restaurar ${sub.name}`
                                : `Arquivar ${sub.name}`
                        "
                        :title="sub.archived ? 'Restaurar' : 'Arquivar'"
                        @click="setArchived(sub, !sub.archived)"
                    >
                        <component
                            :is="sub.archived ? ArchiveRestore : Archive"
                        />
                    </Button>
                </template>
            </li>
            <li v-if="isAdding" class="border-t border-border py-2 pr-6 pl-16">
                <InlineNameForm
                    :url="SubcategoryController.store.url(category.id)"
                    method="post"
                    :label="`Nova subcategoria em ${category.name}`"
                    @done="isAdding = false"
                />
            </li>
        </ul>
    </div>
</template>
