<script setup lang="ts">
import CategoryController from '@/actions/App/Http/Controllers/CategoryController';
import InputError from '@/components/InputError.vue';
import ArchiveRecordButton from '@/components/registry/ArchiveRecordButton.vue';
import EditorForm from '@/components/registry/EditorForm.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useRegistryForm } from '@/composables/useRegistryForm';
import { categoryIcons } from '@/lib/categoryIcons';
import type { CategoryData, CategoryIcon } from '@/types/generated';

const props = defineProps<{ category: CategoryData | null }>();
const emit = defineEmits<{ done: [] }>();

const { form, submit } = useRegistryForm(
    () => props.category,
    (category): { name: string; icon: CategoryIcon } => ({
        name: category?.name ?? '',
        icon: category?.icon ?? 'house',
    }),
    {
        store: () => CategoryController.store.url(),
        update: (id) => CategoryController.update.url(id),
    },
    () => emit('done'),
);
</script>

<template>
    <EditorForm
        :title="category ? 'Editar categoria' : 'Nova categoria'"
        :description="category?.name ?? 'Nome e ícone'"
        :record-id="category?.id ?? null"
        :processing="form.processing"
        @submit="submit"
    >
        <div class="grid content-start gap-2">
            <Label for="category-name">Nome</Label>
            <Input
                id="category-name"
                v-model="form.name"
                maxlength="60"
                :aria-invalid="!!form.errors.name"
            />
            <InputError :message="form.errors.name" />
        </div>

        <fieldset class="grid content-start gap-2">
            <legend class="mb-2 text-sm font-medium">Ícone</legend>
            <div
                class="grid grid-cols-6 gap-2"
                role="radiogroup"
                aria-label="Ícone da categoria"
            >
                <button
                    v-for="(option, value) in categoryIcons"
                    :key="value"
                    type="button"
                    role="radio"
                    :aria-checked="form.icon === value"
                    :aria-label="option.label"
                    :title="option.label"
                    :class="[
                        'flex aspect-square items-center justify-center rounded-md border transition-colors',
                        form.icon === value
                            ? 'border-foreground bg-secondary ring-1 ring-foreground'
                            : 'border-border bg-card hover:bg-accent',
                    ]"
                    @click="form.icon = value"
                >
                    <component
                        :is="option.icon"
                        class="size-5"
                        aria-hidden="true"
                    />
                </button>
            </div>
            <InputError :message="form.errors.icon" />
        </fieldset>

        <template #secondary="{ id }">
            <ArchiveRecordButton
                :url="CategoryController.archived.url(id)"
                @archived="emit('done')"
            />
        </template>
    </EditorForm>
</template>
