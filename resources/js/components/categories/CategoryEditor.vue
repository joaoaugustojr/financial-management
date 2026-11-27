<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Archive, Check, Plus } from '@lucide/vue';
import { computed, watch } from 'vue';
import CategoryController from '@/actions/App/Http/Controllers/CategoryController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { categoryIcons } from '@/lib/categoryIcons';
import type { Category, CategoryIconName } from '@/types/categories';

const props = defineProps<{ category: Category | null }>();
const emit = defineEmits<{ saved: []; archived: [] }>();

const form = useForm<{ name: string; icon: CategoryIconName }>({
    name: '',
    icon: 'house',
});

const isEditing = computed(() => props.category !== null);

watch(
    () => props.category,
    (category) => {
        form.clearErrors();
        form.defaults({
            name: category?.name ?? '',
            icon: category?.icon ?? 'house',
        });
        form.reset();
    },
    { immediate: true },
);

const submit = () => {
    const options = { preserveScroll: true, onSuccess: () => emit('saved') };

    if (props.category) {
        form.patch(CategoryController.update.url(props.category.id), options);

        return;
    }

    form.post(CategoryController.store.url(), {
        ...options,
        onSuccess: () => {
            form.reset();
            emit('saved');
        },
    });
};

const archive = () => {
    if (!props.category) {
        return;
    }

    router.patch(
        CategoryController.archive.url(props.category.id),
        {},
        { preserveScroll: true, onSuccess: () => emit('archived') },
    );
};
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle>{{
                isEditing ? 'Editar categoria' : 'Nova categoria'
            }}</CardTitle>
            <CardDescription>{{
                isEditing ? category?.name : 'Nome e ícone'
            }}</CardDescription>
        </CardHeader>
        <form @submit.prevent="submit">
            <CardContent class="flex flex-col gap-4">
                <div class="grid gap-2">
                    <Label for="category-name">Nome</Label>
                    <Input
                        id="category-name"
                        v-model="form.name"
                        maxlength="60"
                        :aria-invalid="!!form.errors.name"
                        aria-describedby="category-name-error"
                    />
                    <InputError
                        id="category-name-error"
                        :message="form.errors.name"
                    />
                </div>

                <fieldset class="grid gap-2">
                    <legend class="mb-2 text-sm font-medium">Ícone</legend>
                    <div
                        class="grid grid-cols-6 gap-2"
                        role="radiogroup"
                        aria-label="Ícone da categoria"
                    >
                        <button
                            v-for="option in categoryIcons"
                            :key="option.value"
                            type="button"
                            role="radio"
                            :aria-checked="form.icon === option.value"
                            :aria-label="option.label"
                            :title="option.label"
                            :class="[
                                'flex aspect-square items-center justify-center rounded-md border transition-colors',
                                form.icon === option.value
                                    ? 'border-foreground bg-secondary ring-1 ring-foreground'
                                    : 'border-border bg-card hover:bg-accent',
                            ]"
                            @click="form.icon = option.value"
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
            </CardContent>
            <CardFooter class="mt-6 flex justify-between gap-2">
                <Button
                    v-if="isEditing"
                    type="button"
                    variant="ghost"
                    class="text-negative hover:text-negative"
                    @click="archive"
                >
                    <Archive />
                    Arquivar
                </Button>
                <span v-else></span>
                <Button type="submit" :disabled="form.processing">
                    <Spinner v-if="form.processing" />
                    <component :is="isEditing ? Check : Plus" v-else />
                    {{ isEditing ? 'Salvar' : 'Criar categoria' }}
                </Button>
            </CardFooter>
        </form>
    </Card>
</template>
