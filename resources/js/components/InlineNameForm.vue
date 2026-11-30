<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Check, X } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useClearErrorsOnChange } from '@/composables/useClearErrorsOnChange';

const props = defineProps<{
    url: string;
    method: 'post' | 'patch';
    label: string;
    initialName?: string;
}>();

const emit = defineEmits<{ done: [] }>();

const form = useForm({ name: props.initialName ?? '' });

useClearErrorsOnChange(form);

const submit = () => {
    form.submit(props.method, props.url, {
        preserveScroll: true,
        onSuccess: () => emit('done'),
    });
};
</script>

<template>
    <form class="flex flex-col gap-1" @submit.prevent="submit">
        <div class="flex items-center gap-2">
            <Input
                v-model="form.name"
                v-focus
                :aria-label="label"
                :aria-invalid="!!form.errors.name"
                maxlength="60"
                class="h-8"
                @keydown.esc.prevent="emit('done')"
            />
            <Button
                type="submit"
                size="icon-sm"
                :disabled="form.processing"
                aria-label="Salvar"
            >
                <Check />
            </Button>
            <Button
                type="button"
                variant="ghost"
                size="icon-sm"
                aria-label="Cancelar"
                @click="emit('done')"
            >
                <X />
            </Button>
        </div>
        <InputError :message="form.errors.name" />
    </form>
</template>
